<?php

namespace App\Domain\Students\Models;

use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Support\Phone;
use App\Domain\Results\Models\Result;
use App\Domain\Students\Enums\StudentStatus;
use App\Policies\StudentPolicy;
use Carbon\CarbonImmutable;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Aluno da consultoria. Sem dados de saúde (peso, medidas, doenças) — LGPD.
 */
#[UseFactory(StudentFactory::class)]
#[UsePolicy(StudentPolicy::class)]
#[Fillable(['lead_id', 'name', 'phone', 'email', 'instagram', 'goal', 'status', 'notes'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StudentStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * @return HasMany<Result, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    /**
     * Fotos de acompanhamento, da mais antiga para a mais nova (a ordem em que o aluno foi mandando).
     *
     * @return HasMany<StudentPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(StudentPhoto::class)->orderBy('taken_on')->orderBy('id');
    }

    /**
     * O antes/depois mais recente: vira a "foto" do aluno na lista, para reconhecer quem é quem.
     *
     * @return HasOne<Result, $this>
     */
    public function latestResult(): HasOne
    {
        return $this->hasOne(Result::class)->latestOfMany();
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * Período atual (o que termina por último).
     *
     * @return HasOne<Membership, $this>
     */
    public function currentMembership(): HasOne
    {
        return $this->hasOne(Membership::class)->ofMany(['ends_on' => 'max', 'id' => 'max']);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @param  Builder<Student>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $term = trim($term);
        $digits = preg_replace('/\D+/', '', $term) ?? '';

        $query->where(function (Builder $query) use ($term, $digits): void {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('instagram', 'like', '%'.ltrim($term, '@').'%');

            if (strlen($digits) >= 4) {
                $query->orWhere('phone', 'like', "%{$digits}%");
            }
        });
    }

    /**
     * Alunos ativos cujo período atual termina dentro da janela de aviso (ou já terminou e não renovou).
     *
     * @param  Builder<Student>  $query
     */
    #[Scope]
    protected function renewalDue(Builder $query, int $days): void
    {
        $query->where('status', StudentStatus::Active)
            ->whereHas('currentMembership', fn (Builder $query) => $query->where('ends_on', '<=', CarbonImmutable::today()->addDays($days)));
    }

    /**
     * Alunos com parcela vencida e não paga.
     *
     * @param  Builder<Student>  $query
     */
    #[Scope]
    protected function withOverduePayments(Builder $query): void
    {
        $query->whereHas('payments', fn (Builder $query) => $query->overdue());
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        $digits = Phone::digits($this->phone);

        if ($digits === '') {
            return null;
        }

        $url = "https://wa.me/{$digits}";

        if ($message !== null && $message !== '') {
            $url .= '?text='.rawurlencode(str_replace('{nome}', Str::before($this->name, ' '), $message));
        }

        return $url;
    }
}

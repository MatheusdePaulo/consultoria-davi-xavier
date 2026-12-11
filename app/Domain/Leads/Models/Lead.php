<?php

namespace App\Domain\Leads\Models;

use App\Domain\Leads\Enums\LeadPotential;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Support\Phone;
use App\Domain\Students\Models\Student;
use App\Models\User;
use App\Policies\LeadPolicy;
use Database\Factories\LeadFactory;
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
 * Lead do funil. A etapa só muda pela action ChangeLeadStage (que grava o evento das métricas).
 */
#[UseFactory(LeadFactory::class)]
#[UsePolicy(LeadPolicy::class)]
#[Fillable([
    'name', 'phone', 'email', 'instagram', 'source', 'potential', 'next_step', 'objection',
    'owner_user_id', 'next_followup_at', 'notes', 'lost_reason',
])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => LeadSource::class,
            'stage' => LeadStage::class,
            'potential' => LeadPotential::class,
            'went_through_followup' => 'boolean',
            'next_followup_at' => 'datetime',
            'consented_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<LeadEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(LeadEvent::class);
    }

    /**
     * @return HasMany<Sale, $this>
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Aluno criado a partir deste lead (depois da venda).
     *
     * @return HasOne<Student, $this>
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * Busca por nome, telefone, e-mail ou Instagram.
     *
     * @param  Builder<Lead>  $query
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
     * Leads em aberto com follow-up marcado para hoje ou atrasado.
     *
     * @param  Builder<Lead>  $query
     */
    #[Scope]
    protected function followUpDue(Builder $query): void
    {
        $query->whereNotNull('next_followup_at')
            ->where('next_followup_at', '<=', now()->endOfDay())
            ->whereNotIn('stage', [LeadStage::Won, LeadStage::Lost]);
    }

    public function isFollowUpDue(): bool
    {
        return $this->next_followup_at !== null
            && $this->next_followup_at->lte(now()->endOfDay())
            && $this->stage->isOpen();
    }

    /**
     * Link do WhatsApp com a mensagem já preenchida ({nome} vira o primeiro nome do lead).
     */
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

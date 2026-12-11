<?php

namespace App\Domain\Privacy\Models;

use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Support\Phone;
use App\Domain\Privacy\Enums\DataRequestKind;
use App\Domain\Privacy\Enums\DataRequestStatus;
use App\Domain\Students\Models\Student;
use App\Models\User;
use Database\Factories\DataRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pedido do titular feito pelo site (Exclusão de dados). Prazo de resposta em config dxavier.privacy.response_days.
 */
#[UseFactory(DataRequestFactory::class)]
#[Fillable(['kind', 'name', 'phone', 'email', 'details', 'due_on', 'ip'])]
class DataRequest extends Model
{
    /** @use HasFactory<DataRequestFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'open',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => DataRequestKind::class,
            'status' => DataRequestStatus::class,
            'due_on' => 'immutable_date',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * @param  Builder<DataRequest>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', DataRequestStatus::Open);
    }

    public function isOpen(): bool
    {
        return $this->status === DataRequestStatus::Open;
    }

    public function isLate(): bool
    {
        return $this->isOpen() && $this->due_on->isPast() && ! $this->due_on->isToday();
    }

    /**
     * Leads com o mesmo telefone ou e-mail informado no pedido.
     *
     * @return Collection<int, Lead>
     */
    public function matchingLeads(): Collection
    {
        return $this->matching(Lead::query());
    }

    /**
     * @return Collection<int, Student>
     */
    public function matchingStudents(): Collection
    {
        return $this->matching(Student::query());
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Collection<int, TModel>
     */
    private function matching(Builder $query): Collection
    {
        if ($this->phone === null && $this->email === null) {
            return new Collection;
        }

        return $query
            ->where(function (Builder $query): void {
                $query->when($this->phone, fn (Builder $query, string $phone) => $query->orWhere('phone', $phone))
                    ->when($this->email, fn (Builder $query, string $email) => $query->orWhere('email', $email));
            })
            ->orderBy('name')
            ->get();
    }

    public function phoneForDisplay(): ?string
    {
        return $this->phone === null ? null : Phone::format($this->phone);
    }
}

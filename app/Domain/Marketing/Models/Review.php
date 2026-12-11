<?php

namespace App\Domain\Marketing\Models;

use App\Domain\Marketing\Enums\ReviewSource;
use App\Domain\Marketing\Enums\ReviewStatus;
use App\Domain\Students\Models\Student;
use App\Policies\ReviewPolicy;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Avaliação/depoimento de aluno. Vai para o site só aprovada E com autorização (ver canBePublished).
 */
#[UseFactory(ReviewFactory::class)]
#[UsePolicy(ReviewPolicy::class)]
#[Fillable(['student_id', 'author_name', 'rating', 'body', 'source', 'received_on'])]
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'source' => ReviewSource::class,
            'status' => ReviewStatus::class,
            'received_on' => 'immutable_date',
            'authorized_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * O que pode aparecer no site (Fase 6): aprovada e com autorização.
     *
     * @param  Builder<Review>  $query
     */
    #[Scope]
    protected function publishable(Builder $query): void
    {
        $query->where('status', ReviewStatus::Approved)->whereNotNull('authorized_at');
    }

    public function isAuthorized(): bool
    {
        return $this->authorized_at !== null;
    }
}

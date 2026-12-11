<?php

namespace App\Domain\Results\Models;

use App\Domain\Results\Enums\AuthorizationStatus;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Support\PrivatePhoto;
use App\Domain\Students\Models\Student;
use App\Policies\ResultPolicy;
use Database\Factories\ResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Antes/depois de um aluno. Fotos e termo ficam no disco privado e só abrem pelo painel.
 */
#[UseFactory(ResultFactory::class)]
#[UsePolicy(ResultPolicy::class)]
#[Fillable(['student_id', 'display_name', 'period_label', 'caption', 'before_path', 'after_path', 'created_by'])]
class Result extends Model
{
    /** @use HasFactory<ResultFactory> */
    use HasFactory;

    public const DISK = 'local';

    protected $attributes = [
        'status' => 'draft',
        'authorization' => 'pending',
    ];

    protected static function booted(): void
    {
        // Ao excluir, as fotos (e as cópias leves do site) e o termo saem do disco junto (LGPD).
        static::deleted(function (Result $result): void {
            $photos = array_filter([$result->before_path, $result->after_path]);

            Storage::disk(self::DISK)->delete([
                ...$photos,
                ...array_map(PrivatePhoto::siteVariantPath(...), $photos),
                ...array_filter([$result->authorization_path]),
            ]);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ResultStatus::class,
            'authorization' => AuthorizationStatus::class,
            'authorized_at' => 'datetime',
            'revoked_at' => 'datetime',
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
     * Antes e depois na mesma imagem (as fotos que vieram da landing).
     */
    public function isSinglePhoto(): bool
    {
        return $this->before_path === $this->after_path;
    }

    public function isOnSite(): bool
    {
        return $this->status === ResultStatus::Approved && $this->isAuthorized();
    }

    public function isAuthorized(): bool
    {
        return $this->authorization === AuthorizationStatus::Granted;
    }
}

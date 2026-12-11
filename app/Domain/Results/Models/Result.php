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
#[Fillable(['student_id', 'display_name', 'period_label', 'caption', 'before_path', 'after_path', 'second_before_path', 'second_after_path', 'created_by'])]
class Result extends Model
{
    /** @use HasFactory<ResultFactory> */
    use HasFactory;

    public const DISK = 'local';

    /**
     * Posições das fotos: 1ª linha (antes | depois) e, opcional, a 2ª linha (outro ângulo).
     * Cada uma vira a coluna "{posição}_path".
     */
    public const SLOTS = ['before', 'after', 'second_before', 'second_after'];

    protected $attributes = [
        'status' => 'draft',
        'authorization' => 'pending',
    ];

    protected static function booted(): void
    {
        // Ao excluir, as fotos (e as cópias leves do site) e o termo saem do disco junto (LGPD).
        static::deleted(function (Result $result): void {
            $photos = array_values(array_unique($result->photoPaths()));

            Storage::disk(self::DISK)->delete([
                ...$photos,
                ...array_map(PrivatePhoto::siteVariantPath(...), $photos),
                ...array_filter([$result->composite_path, $result->authorization_path]),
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
            'composition' => 'array',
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

    /**
     * Tem a 2ª linha de fotos (outro ângulo): a montagem vira uma grade 2×2.
     */
    public function hasSecondRow(): bool
    {
        return $this->second_before_path !== null;
    }

    /**
     * Fotos originais que existem, por posição (a mesma imagem pode aparecer em "antes" e "depois"
     * quando veio com as duas fotos juntas).
     *
     * @return array<string, string>
     */
    public function photoPaths(): array
    {
        $paths = [];

        foreach (self::SLOTS as $slot) {
            if ($this->{$slot.'_path'} !== null) {
                $paths[$slot] = $this->{$slot.'_path'};
            }
        }

        return $paths;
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

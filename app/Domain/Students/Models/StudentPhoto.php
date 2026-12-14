<?php

namespace App\Domain\Students\Models;

use App\Domain\Results\Models\Result;
use Database\Factories\StudentPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Foto de acompanhamento do aluno (a de cada mês, por exemplo). Fica no disco privado e só abre pelo painel.
 * Duas delas viram um antes/depois: o resultado recebe uma cópia, então apagar uma não mexe na outra.
 */
#[UseFactory(StudentPhotoFactory::class)]
#[Fillable(['student_id', 'path', 'taken_on', 'note', 'created_by'])]
class StudentPhoto extends Model
{
    /** @use HasFactory<StudentPhotoFactory> */
    use HasFactory;

    public const FOLDER = 'students';

    protected static function booted(): void
    {
        // A foto sai do disco junto com o registro (LGPD).
        static::deleted(function (StudentPhoto $photo): void {
            Storage::disk(Result::DISK)->delete($photo->path);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'taken_on' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}

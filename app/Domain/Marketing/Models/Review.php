<?php

namespace App\Domain\Marketing\Models;

use App\Domain\Marketing\Enums\ReviewSource;
use App\Domain\Marketing\Enums\ReviewStatus;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\PrivatePhoto;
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
use Illuminate\Support\Facades\Storage;

/**
 * Avaliação/depoimento de aluno. Vai para o site só aprovada E com autorização (ver publishable).
 *
 * O depoimento é uma CONVERSA (como um print de WhatsApp): lista de mensagens do aluno e do Davi, de texto ou foto.
 * "body" guarda só os textos juntos (para a lista do painel e o alerta de palavras); é preenchido ao salvar.
 * As fotos ficam no disco privado, como as de antes/depois.
 *
 * @property list<array{from: string, type: string, text?: string|null, photo?: string|null}>|null $messages
 */
#[UseFactory(ReviewFactory::class)]
#[UsePolicy(ReviewPolicy::class)]
#[Fillable(['student_id', 'author_name', 'rating', 'body', 'messages', 'source', 'received_on'])]
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    public const FROM_STUDENT = 'aluno';

    public const FROM_DAVI = 'davi';

    public const TYPE_TEXT = 'text';

    public const TYPE_PHOTO = 'photo';

    protected $attributes = [
        'status' => 'pending',
    ];

    protected static function booted(): void
    {
        // Avaliação antiga (só texto) vira uma mensagem do aluno; nas novas, "body" é o resumo dos textos.
        static::saving(function (Review $review): void {
            if (empty($review->messages)) {
                $review->messages = [['from' => self::FROM_STUDENT, 'type' => self::TYPE_TEXT, 'text' => (string) $review->body]];
            }

            $review->body = $review->summary();
        });

        // Ao excluir, as fotos da conversa (e as cópias leves do site) saem do disco junto (LGPD).
        static::deleted(function (Review $review): void {
            $photos = $review->photoPaths();
            Storage::disk(Result::DISK)->delete([...$photos, ...array_map(PrivatePhoto::siteVariantPath(...), $photos)]);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'source' => ReviewSource::class,
            'status' => ReviewStatus::class,
            'messages' => 'array',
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

    /**
     * Textos da conversa juntos, um por linha.
     */
    public function summary(): string
    {
        $texts = array_filter(array_map(
            fn (array $message): string => $message['type'] === self::TYPE_TEXT ? trim((string) ($message['text'] ?? '')) : '',
            $this->messages ?? [],
        ));

        return implode("\n", $texts);
    }

    /**
     * Caminhos das fotos da conversa (no disco privado).
     *
     * @return list<string>
     */
    public function photoPaths(): array
    {
        return array_values(array_filter(array_map(
            fn (array $message): ?string => $message['type'] === self::TYPE_PHOTO ? ($message['photo'] ?? null) : null,
            $this->messages ?? [],
        )));
    }

    /**
     * Caminho da foto da mensagem de número $index, ou null se ela não for uma foto.
     */
    public function photoAt(int $index): ?string
    {
        $message = ($this->messages ?? [])[$index] ?? null;

        return ($message['type'] ?? null) === self::TYPE_PHOTO ? ($message['photo'] ?? null) : null;
    }
}

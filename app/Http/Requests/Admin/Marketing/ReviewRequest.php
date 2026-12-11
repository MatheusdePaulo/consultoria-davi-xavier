<?php

namespace App\Http\Requests\Admin\Marketing;

use App\Domain\Marketing\Enums\ReviewSource;
use App\Domain\Marketing\Models\Review;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $review = $this->route('review');

        return $review instanceof Review
            ? ($this->user()?->can('update', $review) ?? false)
            : ($this->user()?->can('create', Review::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')],
            'author_name' => ['required', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'between:1,5'],
            // Conversa: cada mensagem é do aluno ou do Davi, de texto ou foto (foto nova em "photo" ou a que já existia em "keep")
            'messages' => ['required', 'array', 'min:1', 'max:12'],
            'messages.*.from' => ['required', Rule::in([Review::FROM_STUDENT, Review::FROM_DAVI])],
            'messages.*.type' => ['required', Rule::in([Review::TYPE_TEXT, Review::TYPE_PHOTO])],
            'messages.*.text' => ['nullable', 'required_if:messages.*.type,'.Review::TYPE_TEXT, 'string', 'max:1000'],
            'messages.*.photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'messages.*.keep' => ['nullable', 'string'],
            'source' => ['required', Rule::enum(ReviewSource::class)],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'authorized' => ['boolean'],
        ];
    }

    /**
     * Mensagem de foto precisa de uma foto nova ou de uma que já era desta avaliação.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $review = $this->route('review');
            $existing = $review instanceof Review ? $review->photoPaths() : [];

            foreach ((array) $this->input('messages', []) as $index => $message) {
                if (($message['type'] ?? null) !== Review::TYPE_PHOTO || $this->hasFile("messages.{$index}.photo")) {
                    continue;
                }

                if (! in_array($message['keep'] ?? null, $existing, true)) {
                    $validator->errors()->add("messages.{$index}.photo", 'Escolha a foto desta mensagem.');
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'student_id' => 'aluno', 'author_name' => 'nome exibido', 'rating' => 'nota', 'messages' => 'conversa',
            'messages.*.text' => 'texto da mensagem', 'messages.*.photo' => 'foto',
            'source' => 'onde recebeu', 'received_on' => 'data',
        ];
    }
}

<?php

namespace App\Http\Requests\Admin\Students;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Uma ou várias fotos de acompanhamento do aluno, todas com a mesma data.
 */
class StoreStudentPhotosRequest extends FormRequest
{
    public const MAX_PHOTOS = 12;

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('student')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'photos' => ['required', 'array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'taken_on' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['photos' => 'fotos', 'photos.*' => 'foto', 'taken_on' => 'data', 'note' => 'anotação'];
    }
}

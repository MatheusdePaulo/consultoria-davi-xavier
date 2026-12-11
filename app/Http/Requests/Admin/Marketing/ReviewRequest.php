<?php

namespace App\Http\Requests\Admin\Marketing;

use App\Domain\Marketing\Enums\ReviewSource;
use App\Domain\Marketing\Models\Review;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'body' => ['required', 'string', 'max:1500'],
            'source' => ['required', Rule::enum(ReviewSource::class)],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'authorized' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'student_id' => 'aluno', 'author_name' => 'nome exibido', 'rating' => 'nota', 'body' => 'depoimento',
            'source' => 'onde recebeu', 'received_on' => 'data',
        ];
    }
}

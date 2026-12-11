<?php

namespace App\Http\Requests\Admin\Results;

use App\Domain\Results\Models\Result;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Antes/depois. Na edição as fotos são opcionais (só troca se enviar outra).
 */
class ResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        $result = $this->route('result');

        return $result instanceof Result
            ? ($this->user()?->can('update', $result) ?? false)
            : ($this->user()?->can('create', Result::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $photo = [$this->route('result') instanceof Result ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];

        return [
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')],
            'display_name' => ['required', 'string', 'max:80'],
            'period_label' => ['nullable', 'string', 'max:60'],
            'caption' => ['nullable', 'string', 'max:600'],
            'before_photo' => $photo,
            'after_photo' => $photo,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'student_id' => 'aluno', 'display_name' => 'nome exibido', 'period_label' => 'tempo de acompanhamento',
            'caption' => 'legenda', 'before_photo' => 'foto de antes', 'after_photo' => 'foto de depois',
        ];
    }
}

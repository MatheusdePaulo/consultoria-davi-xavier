<?php

namespace App\Http\Requests\Admin\Students;

use App\Domain\Results\Models\Result;
use App\Domain\Students\Models\Student;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Antes/depois montado com duas fotos de acompanhamento do próprio aluno.
 */
class StudentResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Result::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Student $student */
        $student = $this->route('student');
        $ownPhoto = Rule::exists('student_photos', 'id')->where('student_id', $student->id);

        return [
            'before_photo_id' => ['required', 'integer', $ownPhoto],
            'after_photo_id' => ['required', 'integer', 'different:before_photo_id', $ownPhoto],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['before_photo_id' => 'foto de antes', 'after_photo_id' => 'foto de depois'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'before_photo_id.required' => 'Escolha a foto de antes.',
            'after_photo_id.required' => 'Escolha a foto de depois.',
            'after_photo_id.different' => 'Escolha fotos diferentes para o antes e o depois.',
        ];
    }
}

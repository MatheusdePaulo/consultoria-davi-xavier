<?php

namespace App\Http\Requests\Admin\Students;

use App\Domain\Students\Enums\StudentStatus;
use App\Domain\Students\Models\Student;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cadastro e edição do aluno. Na criação pode vir de um lead (lead_id).
 */
class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $student = $this->route('student');

        return $student instanceof Student
            ? ($this->user()?->can('update', $student) ?? false)
            : ($this->user()?->can('create', Student::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $student = $this->route('student');
        $creating = ! $student instanceof Student;

        return [
            'lead_id' => [Rule::excludeIf(! $creating), 'nullable', 'integer', Rule::exists('leads', 'id'), Rule::unique('students', 'lead_id')],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ()-]{8,20}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'instagram' => ['nullable', 'string', 'max:60'],
            'goal' => ['nullable', 'string', 'max:190'],
            'status' => [Rule::excludeIf($creating), 'required', Rule::enum(StudentStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['lead_id.unique' => 'Este lead já foi cadastrado como aluno.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nome', 'phone' => 'telefone', 'goal' => 'objetivo', 'status' => 'situação', 'notes' => 'observações'];
    }
}

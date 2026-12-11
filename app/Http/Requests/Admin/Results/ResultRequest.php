<?php

namespace App\Http\Requests\Admin\Results;

use App\Domain\Results\Models\Result;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Antes/depois. Na edição as fotos são opcionais (só troca se enviar outra).
 * Só a foto "antes" é obrigatória: sem "depois", ela é uma imagem com as fotos juntas (o sistema separa):
 * 2 lado a lado ou, com combined_layout=grid, 4 em grade 2×2.
 * A 2ª linha (outro ângulo) é opcional e segue a mesma regra.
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
        $result = $this->route('result');
        $editing = $result instanceof Result;
        $photo = ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];
        $keepsSecondRow = $editing && $result->hasSecondRow() && ! $this->boolean('remove_second_row');

        return [
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')],
            'display_name' => ['required', 'string', 'max:80'],
            'period_label' => ['nullable', 'string', 'max:60'],
            'caption' => ['nullable', 'string', 'max:600'],
            'before_photo' => [$editing ? 'nullable' : 'required', ...$photo],
            'after_photo' => ['nullable', ...$photo],
            'second_before_photo' => [$keepsSecondRow ? 'nullable' : 'required_with:second_after_photo', 'nullable', ...$photo],
            'second_after_photo' => ['nullable', ...$photo],
            'remove_second_row' => ['nullable', 'boolean'],
            'combined_layout' => ['nullable', Rule::in(['pair', 'grid'])],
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
            'second_before_photo' => 'foto de antes do 2º ângulo', 'second_after_photo' => 'foto de depois do 2º ângulo',
        ];
    }
}

<?php

namespace App\Http\Requests\Admin\Results;

use App\Domain\Results\Models\Result;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Enquadramento aprovado no painel: de qual foto vem cada quadro e a janela visível.
 * Os números são conferidos de novo no ResultComposer (sem área vazia, sem esticar).
 */
class ResultFramingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $result = $this->route('result');

        return $result instanceof Result && ($this->user()?->can('update', $result) ?? false);
    }

    /**
     * O formulário manda tudo num campo só, em JSON.
     */
    protected function prepareForValidation(): void
    {
        $cells = json_decode((string) $this->input('composition'), true);

        $this->merge(['cells' => is_array($cells) ? $cells : null]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $result = $this->route('result');
        $count = $result instanceof Result && $result->hasSecondRow() ? 4 : 2;

        return [
            'cells' => ['required', 'array', "size:{$count}"],
            'cells.*.slot' => ['required', Rule::in(array_keys($result->photoPaths()))],
            'cells.*.region' => ['required', 'array:x,y,w,h'],
            'cells.*.region.*' => ['required', 'numeric', 'min:0', 'max:20000'],
            'cells.*.crop' => ['required', 'array:x,y,w'],
            'cells.*.crop.*' => ['required', 'numeric', 'min:0', 'max:20000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['cells.*' => 'O enquadramento veio incompleto. Recarregue a página e tente de novo.'];
    }
}

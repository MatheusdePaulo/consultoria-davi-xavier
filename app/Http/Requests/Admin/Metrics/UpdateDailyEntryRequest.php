<?php

namespace App\Http\Requests\Admin\Metrics;

use App\Domain\Core\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class UpdateDailyEntryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'welcomes' => ['required', 'integer', 'min:0', 'max:10000'],
            'responses' => ['required', 'integer', 'min:0', 'max:10000'],
            // Caixa só vem de quem vê o financeiro; o assistente nem recebe o campo.
            'cash_revenue' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->filled('cash_revenue') || $validator->errors()->has('cash_revenue')) {
                    return;
                }

                try {
                    Money::parse($this->string('cash_revenue')->toString());
                } catch (InvalidArgumentException) {
                    $validator->errors()->add('cash_revenue', 'Valor inválido. Use o formato 1.850,00.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['welcomes' => 'boas-vindas', 'responses' => 'respostas', 'cash_revenue' => 'faturamento de caixa', 'notes' => 'observações'];
    }
}

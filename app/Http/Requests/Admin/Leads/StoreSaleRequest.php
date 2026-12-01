<?php

namespace App\Http\Requests\Admin\Leads;

use App\Domain\Core\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class StoreSaleRequest extends FormRequest
{
    /**
     * Venda tem valor: só quem acessa o financeiro registra.
     */
    public function authorize(): bool
    {
        return ($this->user()?->can('access-finance') ?? false)
            && $this->user()->can('update', $this->route('lead'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'string', 'max:20'],
            'sold_on' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:190'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('amount')) {
                    return;
                }

                try {
                    if (Money::parse($this->string('amount')->toString()) <= 0) {
                        $validator->errors()->add('amount', 'Informe um valor maior que zero.');
                    }
                } catch (InvalidArgumentException) {
                    $validator->errors()->add('amount', 'Valor inválido. Use o formato 3.200,00.');
                }
            },
        ];
    }

    public function amountCents(): int
    {
        return Money::parse($this->validated('amount'));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['amount' => 'valor', 'sold_on' => 'data da venda', 'notes' => 'observação'];
    }
}

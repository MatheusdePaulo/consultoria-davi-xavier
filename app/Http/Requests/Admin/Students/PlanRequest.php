<?php

namespace App\Http\Requests\Admin\Students;

use App\Domain\Core\Support\Money;
use App\Domain\Core\Validation\MoneyAmount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-settings') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:36'],
            'price' => ['required', 'string', 'max:20', new MoneyAmount],
            'installments' => ['required', 'integer', 'min:1', 'max:24'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array{name: string, duration_months: int, price_cents: int, installments: int, is_active: bool}
     */
    public function planData(): array
    {
        return [
            'name' => $this->validated('name'),
            'duration_months' => (int) $this->validated('duration_months'),
            'price_cents' => Money::parse($this->validated('price')),
            'installments' => (int) $this->validated('installments'),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nome', 'duration_months' => 'duração', 'price' => 'valor', 'installments' => 'parcelas'];
    }
}

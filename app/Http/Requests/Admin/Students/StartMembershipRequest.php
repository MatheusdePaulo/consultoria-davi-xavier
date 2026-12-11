<?php

namespace App\Http\Requests\Admin\Students;

use App\Domain\Core\Support\Money;
use App\Domain\Core\Validation\MoneyAmount;
use App\Domain\Students\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Novo período (primeiro ou renovação). Tem valor: só quem acessa o financeiro.
 */
class StartMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('access-finance') ?? false)
            && $this->user()->can('update', $this->route('student'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'starts_on' => ['required', 'date'],
            'price' => ['required', 'string', 'max:20', new MoneyAmount],
            'installments' => ['required', 'integer', 'min:1', 'max:24'],
            'first_due_on' => ['required', 'date'],
            'first_paid' => ['boolean'],
            'method' => ['nullable', 'required_if_accepted:first_paid', Rule::enum(PaymentMethod::class)],
        ];
    }

    public function priceCents(): int
    {
        return Money::parse($this->validated('price'));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'plan_id' => 'plano', 'starts_on' => 'início', 'price' => 'valor total', 'installments' => 'parcelas',
            'first_due_on' => '1º vencimento', 'method' => 'forma de pagamento',
        ];
    }
}

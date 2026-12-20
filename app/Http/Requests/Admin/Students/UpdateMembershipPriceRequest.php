<?php

namespace App\Http\Requests\Admin\Students;

use App\Domain\Core\Support\Money;
use App\Domain\Core\Validation\MoneyAmount;
use App\Domain\Students\Models\Membership;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Corrigir o valor total de um período. Tem valor: só quem acessa o financeiro.
 * Com entrada, o valor novo tem que ser maior que ela.
 */
class UpdateMembershipPriceRequest extends FormRequest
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
            'new_price' => ['required', 'string', 'max:20', new MoneyAmount],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('new_price')) {
                    return;
                }

                /** @var Membership $membership */
                $membership = $this->route('membership');
                $downPaymentCents = (int) $membership->payments()->where('installment', 0)->sum('amount_cents');

                if ($downPaymentCents > 0 && $this->priceCents() <= $downPaymentCents) {
                    $validator->errors()->add('new_price', 'O valor tem que ser maior que a entrada ('.Money::format($downPaymentCents).').');
                }
            },
        ];
    }

    public function priceCents(): int
    {
        return Money::parse($this->validated('new_price'));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['new_price' => 'valor total'];
    }
}

<?php

namespace App\Http\Requests\Admin\Students;

use App\Domain\Core\Support\Money;
use App\Domain\Core\Validation\MoneyAmount;
use App\Domain\Leads\Enums\PaymentTerms;
use App\Domain\Students\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Novo período (primeiro ou renovação), com o pagamento igual ao da venda do lead:
 * à vista ou a prazo, Pix ou cartão. A prazo pede o número de parcelas; no Pix, também o 1º vencimento
 * e, se tiver, a entrada (menor que o valor total).
 * Tem valor: só quem acessa o financeiro.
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
            'payment_terms' => ['required', Rule::enum(PaymentTerms::class)],
            'method' => ['required', Rule::in([PaymentMethod::Pix->value, PaymentMethod::CreditCard->value])],
            'installments' => ['exclude_unless:payment_terms,installments', 'required', 'integer', 'min:2', 'max:24'],
            'first_due_on' => ['exclude_unless:payment_terms,installments', 'exclude_unless:method,pix', 'required', 'date'],
            'first_paid' => ['boolean'],
            'down_payment' => ['exclude_unless:payment_terms,installments', 'exclude_unless:method,pix', 'nullable', 'string', 'max:20', new MoneyAmount],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['price', 'down_payment']) || $this->downPaymentCents() === 0) {
                    return;
                }

                if ($this->downPaymentCents() >= $this->priceCents()) {
                    $validator->errors()->add('down_payment', 'A entrada tem que ser menor que o valor total.');
                }
            },
        ];
    }

    public function priceCents(): int
    {
        return Money::parse($this->validated('price'));
    }

    public function downPaymentCents(): int
    {
        $downPayment = $this->safe()->input('down_payment');

        return $downPayment !== null && $downPayment !== '' ? Money::parse($downPayment) : 0;
    }

    public function paymentTerms(): PaymentTerms
    {
        return PaymentTerms::from($this->validated('payment_terms'));
    }

    public function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::from($this->validated('method'));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'plan_id' => 'plano', 'starts_on' => 'início', 'price' => 'valor total', 'payment_terms' => 'à vista ou a prazo',
            'method' => 'forma de pagamento', 'installments' => 'parcelas', 'first_due_on' => '1º vencimento', 'down_payment' => 'entrada',
        ];
    }
}

<?php

namespace App\Http\Requests\Admin\Leads;

use App\Domain\Core\Support\Money;
use App\Domain\Core\Validation\MoneyAmount;
use App\Domain\Leads\Enums\PaymentTerms;
use App\Domain\Students\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

/**
 * Venda fechada no lead: valor, plano e como foi paga (à vista ou a prazo, Pix ou cartão).
 * A prazo pede o número de parcelas; no Pix, também o 1º vencimento e, se tiver, a entrada (menor que o valor).
 */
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
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'payment_terms' => ['required', Rule::enum(PaymentTerms::class)],
            'method' => ['required', Rule::in([PaymentMethod::Pix->value, PaymentMethod::CreditCard->value])],
            'installments' => ['exclude_unless:payment_terms,installments', 'required', 'integer', 'min:2', 'max:24'],
            'first_due_on' => ['exclude_unless:payment_terms,installments', 'exclude_unless:method,pix', 'required', 'date', 'after_or_equal:sold_on'],
            'first_paid' => ['boolean'],
            'down_payment' => ['exclude_unless:payment_terms,installments', 'exclude_unless:method,pix', 'nullable', 'string', 'max:20', new MoneyAmount],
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
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['amount', 'down_payment']) || $this->downPaymentCents() === 0) {
                    return;
                }

                if ($this->downPaymentCents() >= $this->amountCents()) {
                    $validator->errors()->add('down_payment', 'A entrada tem que ser menor que o valor total.');
                }
            },
        ];
    }

    public function amountCents(): int
    {
        return Money::parse($this->validated('amount'));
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
            'amount' => 'valor', 'sold_on' => 'data da venda', 'notes' => 'observação', 'plan_id' => 'plano',
            'payment_terms' => 'à vista ou a prazo', 'method' => 'forma de pagamento', 'installments' => 'parcelas',
            'first_due_on' => '1º vencimento', 'down_payment' => 'entrada',
        ];
    }
}

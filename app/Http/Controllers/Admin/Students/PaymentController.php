<?php

namespace App\Http\Controllers\Admin\Students;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Students\Enums\PaymentMethod;
use App\Domain\Students\Models\Payment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Students\ReceivePaymentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Baixa de parcela (entra no Fat. Caixa do dia do pagamento) e desfazer, para clique errado.
 */
class PaymentController extends Controller
{
    public function store(ReceivePaymentRequest $request, Payment $payment, AuditLogger $audit): RedirectResponse
    {
        abort_if($payment->paid_on !== null, 422, 'Esta parcela já está paga.');

        $payment->update([
            'paid_on' => $request->validated('paid_on'),
            'method' => PaymentMethod::from($request->validated('method')),
            'received_by' => $request->user()->id,
        ]);

        $audit->record(AuditEvent::PaymentReceived, $payment, ['student_id' => $payment->student_id, 'amount_cents' => $payment->amount_cents]);

        return back()->with('status', ($payment->isDownPayment() ? 'Entrada' : "Parcela {$payment->label()}").' paga.');
    }

    public function destroy(Payment $payment, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('access-finance');

        $payment->update(['paid_on' => null, 'method' => null, 'received_by' => null]);
        $audit->record(AuditEvent::PaymentReverted, $payment, ['student_id' => $payment->student_id, 'amount_cents' => $payment->amount_cents]);

        return back()->with('status', 'Baixa desfeita: a parcela voltou para "a vencer".');
    }
}

<?php

namespace App\Http\Controllers\Admin\Leads;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Leads\Actions\CloseSale;
use App\Domain\Leads\Models\Lead;
use App\Domain\Students\Models\Plan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Leads\StoreSaleRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;

class LeadSaleController extends Controller
{
    /**
     * Venda fechada: registra a venda, cadastra o lead como aluno (se ainda não for) e abre o período com as parcelas.
     */
    public function store(StoreSaleRequest $request, Lead $lead, CloseSale $closeSale, AuditLogger $audit): RedirectResponse
    {
        $wasStudent = $lead->student()->exists();

        $sale = $closeSale->handle(
            $lead,
            Plan::query()->findOrFail($request->integer('plan_id')),
            $request->amountCents(),
            CarbonImmutable::parse($request->validated('sold_on')),
            $request->paymentTerms(),
            $request->paymentMethod(),
            (int) $request->validated('installments', 1),
            $request->validated('first_due_on') ? CarbonImmutable::parse($request->validated('first_due_on')) : null,
            $request->boolean('first_paid'),
            $request->user(),
            $request->validated('notes'),
            $request->downPaymentCents(),
        );
        $membership = $sale->membership;

        $audit->record(AuditEvent::SaleRegistered, $sale, ['lead_id' => $lead->id, 'type' => $sale->type->value, 'amount_cents' => $sale->amount_cents]);

        if (! $wasStudent) {
            $audit->record(AuditEvent::StudentCreated, $membership->student, ['lead_id' => $lead->id]);
        }

        $audit->record(AuditEvent::MembershipStarted, $membership, [
            'student_id' => $membership->student_id, 'kind' => $membership->kind->value,
            'price_cents' => $membership->price_cents, 'installments' => $membership->card_installments ?? $membership->payments->reject->isDownPayment()->count(),
            'payment_method' => $membership->payment_method?->value, 'down_payment_cents' => $request->downPaymentCents(),
        ]);

        return redirect()->route('admin.leads.show', $lead)->with('status', "{$sale->type->label()} registrada. {$lead->name} já está em Alunos, com as parcelas.");
    }
}

<?php

namespace App\Http\Controllers\Admin\Students;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Students\Actions\ChangeMembershipPrice;
use App\Domain\Students\Actions\StartMembership;
use App\Domain\Students\Models\Membership;
use App\Domain\Students\Models\Plan;
use App\Domain\Students\Models\Student;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Students\StartMembershipRequest;
use App\Http\Requests\Admin\Students\UpdateMembershipPriceRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;

class MembershipController extends Controller
{
    public function store(StartMembershipRequest $request, Student $student, StartMembership $startMembership, AuditLogger $audit): RedirectResponse
    {
        $membership = $startMembership->handle(
            $student,
            Plan::query()->findOrFail($request->integer('plan_id')),
            CarbonImmutable::parse($request->validated('starts_on')),
            $request->priceCents(),
            $request->paymentTerms(),
            $request->paymentMethod(),
            (int) $request->validated('installments', 1),
            $request->validated('first_due_on') ? CarbonImmutable::parse($request->validated('first_due_on')) : null,
            $request->boolean('first_paid'),
            $request->user(),
            $request->downPaymentCents(),
        );

        $audit->record(AuditEvent::MembershipStarted, $membership, [
            'student_id' => $student->id, 'kind' => $membership->kind->value,
            'price_cents' => $membership->price_cents, 'installments' => (int) $request->validated('installments', 1),
            'payment_method' => $membership->payment_method?->value, 'down_payment_cents' => $request->downPaymentCents(),
        ]);

        return redirect()->route('admin.students.show', $student)->with('status', "{$membership->kind->label()} registrada.");
    }

    /**
     * Corrige o valor total do período e recalcula as parcelas (e a venda do lead, se tiver).
     */
    public function updatePrice(UpdateMembershipPriceRequest $request, Student $student, Membership $membership, ChangeMembershipPrice $changeMembershipPrice, AuditLogger $audit): RedirectResponse
    {
        $previousCents = $membership->price_cents;
        $changeMembershipPrice->handle($membership, $request->priceCents());

        $audit->record(AuditEvent::MembershipPriceChanged, $membership, [
            'student_id' => $student->id, 'from_cents' => $previousCents, 'to_cents' => $membership->price_cents,
        ]);

        return redirect()->route('admin.students.show', $student)->with('status', 'Valor corrigido e parcelas recalculadas.');
    }
}

<?php

namespace App\Http\Controllers\Admin\Students;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Students\Actions\StartMembership;
use App\Domain\Students\Enums\PaymentMethod;
use App\Domain\Students\Models\Plan;
use App\Domain\Students\Models\Student;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Students\StartMembershipRequest;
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
            (int) $request->validated('installments'),
            CarbonImmutable::parse($request->validated('first_due_on')),
            $request->user(),
            $request->boolean('first_paid') ? PaymentMethod::from($request->validated('method')) : null,
        );

        $audit->record(AuditEvent::MembershipStarted, $membership, [
            'student_id' => $student->id, 'kind' => $membership->kind->value,
            'price_cents' => $membership->price_cents, 'installments' => (int) $request->validated('installments'),
        ]);

        return redirect()->route('admin.students.show', $student)->with('status', "{$membership->kind->label()} registrada.");
    }
}

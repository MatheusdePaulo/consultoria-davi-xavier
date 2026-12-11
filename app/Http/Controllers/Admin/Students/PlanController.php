<?php

namespace App\Http\Controllers\Admin\Students;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Students\Models\Plan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Students\PlanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Planos não são apagados, só desativados: os períodos antigos continuam apontando para eles.
 */
class PlanController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-settings');

        return view('admin.students.plans', ['plans' => Plan::query()->orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function store(PlanRequest $request, AuditLogger $audit): RedirectResponse
    {
        $plan = Plan::create($request->planData());
        $audit->record(AuditEvent::PlanSaved, $plan, $plan->only(['name', 'duration_months', 'price_cents', 'installments']));

        return redirect()->route('admin.plans.index')->with('status', 'Plano criado.');
    }

    public function update(PlanRequest $request, Plan $plan, AuditLogger $audit): RedirectResponse
    {
        $plan->update($request->planData());

        if ($plan->wasChanged()) {
            $audit->record(AuditEvent::PlanSaved, $plan, $audit->changesOf($plan));
        }

        return redirect()->route('admin.plans.index')->with('status', 'Plano atualizado.');
    }
}

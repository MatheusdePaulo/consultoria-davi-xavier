<?php

namespace App\Http\Controllers\Admin\Leads;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Actions\CreateLead;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Support\Phone;
use App\Domain\Students\Models\Plan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Leads\LeadRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Lead::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'stage' => ['nullable', Rule::enum(LeadStage::class)],
            'source' => ['nullable', Rule::enum(LeadSource::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'due' => ['nullable', 'boolean'],
        ]);

        $leads = Lead::query()
            ->with('owner:id,name')
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->search($term))
            ->when($filters['stage'] ?? null, fn (Builder $query, string $stage) => $query->where('stage', $stage))
            ->when($filters['source'] ?? null, fn (Builder $query, string $source) => $query->where('source', $source))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->when($filters['due'] ?? false, fn (Builder $query) => $query->followUpDue()->orderBy('next_followup_at'))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.leads.index', [
            'leads' => $leads,
            'filters' => $filters,
            'stages' => LeadStage::cases(),
            'sources' => LeadSource::cases(),
            'dueCount' => Lead::query()->followUpDue()->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Lead::class);

        return view('admin.leads.form', $this->formData(new Lead(['source' => LeadSource::Instagram])));
    }

    public function store(LeadRequest $request, CreateLead $createLead, AuditLogger $audit): RedirectResponse
    {
        $data = $request->safe()->except('stage');
        $stage = $request->validated('stage') !== null ? LeadStage::from($request->validated('stage')) : LeadStage::New;

        $lead = $createLead->handle($data, $stage, $request->user());
        $audit->record(AuditEvent::LeadCreated, $lead, ['name' => $lead->name, 'source' => $lead->source->value, 'stage' => $lead->stage->value]);

        return redirect()->route('admin.leads.show', $lead)->with('status', 'Lead cadastrado.');
    }

    public function show(Request $request, Lead $lead, Settings $settings): View
    {
        Gate::authorize('view', $lead);

        $lead->load(['events' => fn ($query) => $query->with('user:id,name')->orderByDesc('occurred_at')->orderByDesc('id'), 'owner:id,name', 'student:id,lead_id']);

        $canSeeMoney = $request->user()->can('access-finance');

        if ($canSeeMoney) {
            $lead->load(['sales' => fn ($query) => $query->with('membership.payments')->orderByDesc('sold_on')]);
        }

        return view('admin.leads.show', [
            'lead' => $lead,
            'quickStages' => LeadStage::quickTargets(),
            'templates' => [
                'Boas-vindas' => $settings->get('automation.welcome_template'),
                'FUP 1' => $settings->get('automation.fup_template_1'),
                'FUP 2' => $settings->get('automation.fup_template_2'),
                'FUP 3' => $settings->get('automation.fup_template_3'),
            ],
            'plans' => $canSeeMoney ? Plan::query()->where('is_active', true)->orderBy('name')->get() : collect(),
            'pixChargeTemplate' => (string) $settings->get('automation.pix_charge_template'),
            'pixKey' => (string) $settings->get('company.pix_key'),
        ]);
    }

    public function edit(Lead $lead): View
    {
        Gate::authorize('update', $lead);

        return view('admin.leads.form', $this->formData($lead));
    }

    public function update(LeadRequest $request, Lead $lead, AuditLogger $audit): RedirectResponse
    {
        $lead->fill($request->validated());
        $lead->phone = Phone::normalize($request->validated('phone'));
        $lead->source = LeadSource::from($request->validated('source'));
        $lead->save();

        if ($lead->wasChanged()) {
            $audit->record(AuditEvent::LeadUpdated, $lead, $audit->changesOf($lead));
        }

        return redirect()->route('admin.leads.show', $lead)->with('status', 'Lead atualizado.');
    }

    /**
     * Exclusão definitiva (LGPD): apaga o lead e a linha do tempo; as vendas ficam, sem o vínculo.
     */
    public function destroy(Lead $lead, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $lead);

        $audit->record(AuditEvent::LeadDeleted, properties: ['lead_id' => $lead->id, 'stage' => $lead->stage->value]);
        $lead->delete();

        return redirect()->route('admin.leads.index')->with('status', 'Lead excluído definitivamente.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Lead $lead): array
    {
        return [
            'lead' => $lead,
            'sources' => LeadSource::cases(),
            'initialStages' => [LeadStage::New, ...LeadStage::quickTargets()],
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ];
    }
}

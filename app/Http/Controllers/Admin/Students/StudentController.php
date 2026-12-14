<?php

namespace App\Http\Controllers\Admin\Students;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Support\Phone;
use App\Domain\Students\Actions\DeleteStudent;
use App\Domain\Students\Enums\PaymentMethod;
use App\Domain\Students\Enums\StudentStatus;
use App\Domain\Students\Models\Plan;
use App\Domain\Students\Models\Student;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Students\StudentRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    /**
     * Lista com três visões: todos, renovações (período acabando) e em atraso (só financeiro).
     */
    public function index(Request $request, Settings $settings): View
    {
        Gate::authorize('viewAny', Student::class);

        $canSeeMoney = $request->user()->can('access-finance');
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(StudentStatus::class)],
            'view' => ['nullable', Rule::in($canSeeMoney ? ['renewals', 'overdue'] : ['renewals'])],
        ]);
        $noticeDays = (int) $settings->get('students.renewal_notice_days');

        $students = Student::query()
            ->with(['currentMembership', 'latestResult'])
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->search($term))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when(($filters['view'] ?? null) === 'renewals', fn (Builder $query) => $query->renewalDue($noticeDays))
            ->when(($filters['view'] ?? null) === 'overdue', fn (Builder $query) => $query->withOverduePayments())
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
            'filters' => $filters,
            'statuses' => StudentStatus::cases(),
            'canSeeMoney' => $canSeeMoney,
            'noticeDays' => $noticeDays,
            'renewalCount' => Student::query()->renewalDue($noticeDays)->count(),
            'overdueCount' => $canSeeMoney ? Student::query()->withOverduePayments()->count() : 0,
        ]);
    }

    /**
     * Pode vir de um lead (?lead=ID): os dados de contato já chegam preenchidos.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Student::class);

        $lead = $request->integer('lead') > 0 ? Lead::query()->find($request->integer('lead')) : null;

        return view('admin.students.form', [
            'student' => new Student($lead ? $lead->only(['name', 'phone', 'email', 'instagram']) + ['lead_id' => $lead->id] : []),
            'lead' => $lead,
            'statuses' => StudentStatus::cases(),
        ]);
    }

    public function store(StudentRequest $request, AuditLogger $audit): RedirectResponse
    {
        $student = new Student($request->validated());
        $student->phone = Phone::normalize($request->validated('phone'));
        $student->status = StudentStatus::Active;
        $student->save();

        $audit->record(AuditEvent::StudentCreated, $student, ['lead_id' => $student->lead_id]);

        return redirect()->route('admin.students.show', $student)->with('status', 'Aluno cadastrado. Agora abra o primeiro período.');
    }

    public function show(Request $request, Student $student, Settings $settings): View
    {
        Gate::authorize('view', $student);

        $canSeeMoney = $request->user()->can('access-finance');
        $student->load(['lead:id,name', 'memberships' => fn ($query) => $query->orderByDesc('ends_on'), 'results' => fn ($query) => $query->latest(), 'photos']);

        if ($canSeeMoney) {
            $student->load('memberships.payments');
        }

        $current = $student->memberships->first();

        return view('admin.students.show', [
            'student' => $student,
            'current' => $current,
            'previous' => $student->memberships->slice(1),
            'canSeeMoney' => $canSeeMoney,
            'plans' => $canSeeMoney ? Plan::query()->where('is_active', true)->orderBy('name')->get() : collect(),
            'methods' => PaymentMethod::cases(),
            'nextStart' => $current ? $current->ends_on->addDay() : today()->toImmutable(),
            'renewalSoon' => $current !== null && $current->daysLeft() <= (int) $settings->get('students.renewal_notice_days'),
            'pixChargeTemplate' => (string) $settings->get('automation.pix_charge_template'),
            'pixKey' => (string) $settings->get('company.pix_key'),
            'templates' => array_filter([
                'Renovação' => $settings->get('automation.renewal_template'),
                'Lembrete de parcela' => $canSeeMoney ? $settings->get('automation.payment_reminder_template') : null,
                'Pedido de avaliação' => $settings->get('automation.review_request_template'),
            ]),
        ]);
    }

    public function edit(Student $student): View
    {
        Gate::authorize('update', $student);

        return view('admin.students.form', ['student' => $student, 'lead' => null, 'statuses' => StudentStatus::cases()]);
    }

    public function update(StudentRequest $request, Student $student, AuditLogger $audit): RedirectResponse
    {
        $student->fill($request->validated());
        $student->phone = Phone::normalize($request->validated('phone'));
        $student->save();

        if ($student->wasChanged()) {
            $audit->record(AuditEvent::StudentUpdated, $student, $audit->changesOf($student));
        }

        return redirect()->route('admin.students.show', $student)->with('status', 'Aluno atualizado.');
    }

    /**
     * Exclusão definitiva (LGPD). Parcelas já pagas ficam no caixa, sem o vínculo.
     */
    public function destroy(Student $student, DeleteStudent $deleteStudent, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $student);

        $audit->record(AuditEvent::StudentDeleted, properties: ['student_id' => $student->id]);
        $deleteStudent->handle($student);

        return redirect()->route('admin.students.index')->with('status', 'Aluno excluído definitivamente.');
    }
}

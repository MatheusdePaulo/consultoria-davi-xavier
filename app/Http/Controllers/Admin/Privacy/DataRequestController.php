<?php

namespace App\Http\Controllers\Admin\Privacy;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Privacy\Enums\DataRequestStatus;
use App\Domain\Privacy\Models\DataRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Privacy\ResolveDataRequestRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pedidos LGPD feitos pelo site. O dono localiza os dados (leads/alunos com o mesmo contato),
 * exclui/corrige pelas telas de sempre e registra aqui o que foi feito e respondido.
 */
class DataRequestController extends Controller
{
    public function index(): View
    {
        Gate::authorize('handle-data-requests');

        return view('admin.privacy.index', [
            'open' => DataRequest::query()->open()->orderBy('due_on')->orderBy('id')->get(),
            'closed' => DataRequest::query()->where('status', '!=', DataRequestStatus::Open)->with('resolver')->latest('resolved_at')->limit(30)->get(),
        ]);
    }

    public function show(DataRequest $dataRequest): View
    {
        Gate::authorize('handle-data-requests');

        return view('admin.privacy.show', [
            'dataRequest' => $dataRequest->load('resolver'),
            'leads' => $dataRequest->matchingLeads(),
            'students' => $dataRequest->matchingStudents(),
        ]);
    }

    public function update(ResolveDataRequestRequest $request, DataRequest $dataRequest, AuditLogger $audit): RedirectResponse
    {
        $dataRequest->forceFill([
            'status' => $request->enum('status', DataRequestStatus::class),
            'resolution' => $request->validated('resolution'),
            'resolved_at' => now(),
            'resolved_by' => $request->user()->id,
        ])->save();

        $audit->record(AuditEvent::DataRequestResolved, $dataRequest, ['status' => $dataRequest->status->value]);

        return redirect()->route('admin.privacy.index')->with('status', 'Pedido registrado como '.mb_strtolower($dataRequest->status->label()).'.');
    }
}

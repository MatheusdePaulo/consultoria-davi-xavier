<?php

namespace App\Http\Controllers\Admin\Results;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Results\Enums\AuthorizationStatus;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Results\GrantAuthorizationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Autorização de imagem (termo assinado) e a situação do antes/depois.
 * Revogar tira do site na hora (vai para "Arquivado").
 */
class ResultAuthorizationController extends Controller
{
    public function store(GrantAuthorizationRequest $request, Result $result, AuditLogger $audit): RedirectResponse
    {
        $previous = $result->authorization_path;
        $file = $request->file('term_file');

        $result->authorization_path = $file->storeAs('results/terms', Str::random(40).'.'.$file->extension(), Result::DISK);
        $result->authorization = AuthorizationStatus::Granted;
        $result->authorized_at = now();
        $result->revoked_at = null;
        $result->save();

        if ($previous !== null && $previous !== $result->authorization_path) {
            Storage::disk(Result::DISK)->delete($previous);
        }

        $audit->record(AuditEvent::ResultAuthorized, $result);

        return redirect()->route('admin.results.show', $result)->with('status', 'Autorização registrada.');
    }

    public function destroy(Result $result, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('update', $result);

        $result->authorization = AuthorizationStatus::Revoked;
        $result->revoked_at = now();

        if ($result->status === ResultStatus::Approved) {
            $result->status = ResultStatus::Archived;
        }

        $result->save();
        $audit->record(AuditEvent::ResultAuthorizationRevoked, $result);

        return redirect()->route('admin.results.show', $result)->with('status', 'Autorização revogada: o antes/depois saiu do site.');
    }

    public function update(Request $request, Result $result, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ResultStatus::class)]]);
        $status = ResultStatus::from($data['status']);

        if ($status === ResultStatus::Approved) {
            Gate::authorize('approve', $result);

            if (! $result->isAuthorized()) {
                return back()->withErrors(['status' => 'Só dá para aprovar com a autorização assinada.']);
            }
        } else {
            Gate::authorize('update', $result);
        }

        $from = $result->status;
        $result->status = $status;
        $result->save();

        $audit->record(AuditEvent::ResultStatusChanged, $result, ['from' => $from->value, 'to' => $status->value]);

        $message = $result->isOnSite() ? 'Antes/depois aparecendo no site.' : "Situação: {$status->label()}. Fora do site.";

        // Da página do aluno, volta para ela.
        if ($request->boolean('from_student')) {
            return back()->with('status', $message);
        }

        return redirect()->route('admin.results.show', $result)->with('status', $message);
    }
}

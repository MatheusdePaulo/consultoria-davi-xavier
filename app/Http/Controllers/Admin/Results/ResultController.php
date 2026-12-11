<?php

namespace App\Http\Controllers\Admin\Results;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Services\Settings;
use App\Domain\Core\Support\ComplianceWords;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\PrivatePhoto;
use App\Domain\Students\Models\Student;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Results\ResultRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Galeria de antes/depois. As imagens só abrem por aqui (disco privado, sem cache).
 */
class ResultController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Result::class);

        $filters = $request->validate(['status' => ['nullable', Rule::enum(ResultStatus::class)]]);

        return view('admin.results.index', [
            'results' => Result::query()
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                ->latest()
                ->paginate(24)
                ->withQueryString(),
            'filters' => $filters,
            'statuses' => ResultStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Result::class);

        $student = $request->integer('aluno') > 0 ? Student::query()->find($request->integer('aluno')) : null;

        return view('admin.results.form', [
            'result' => new Result(['student_id' => $student?->id, 'display_name' => $student?->name]),
            'students' => $this->students(),
        ]);
    }

    public function store(ResultRequest $request, PrivatePhoto $photos, AuditLogger $audit): RedirectResponse
    {
        $result = Result::create([
            ...$request->safe()->only(['student_id', 'display_name', 'period_label', 'caption']),
            'before_path' => $photos->store($request->file('before_photo')),
            'after_path' => $photos->store($request->file('after_photo')),
            'created_by' => $request->user()->id,
        ]);

        $audit->record(AuditEvent::ResultCreated, $result, ['student_id' => $result->student_id]);

        return redirect()->route('admin.results.show', $result)->with('status', 'Antes/depois salvo como rascunho. Falta a autorização assinada.');
    }

    public function show(Result $result, ComplianceWords $compliance, Settings $settings): View
    {
        Gate::authorize('view', $result);

        return view('admin.results.show', [
            'result' => $result->load('student:id,name'),
            'alerts' => $compliance->foundIn($result->caption),
            'disclaimer' => $settings->get('compliance.results_disclaimer'),
        ]);
    }

    public function edit(Result $result): View
    {
        Gate::authorize('update', $result);

        return view('admin.results.form', ['result' => $result, 'students' => $this->students()]);
    }

    public function update(ResultRequest $request, Result $result, PrivatePhoto $photos, AuditLogger $audit): RedirectResponse
    {
        $result->fill($request->safe()->only(['student_id', 'display_name', 'period_label', 'caption']));
        $replaced = [];

        foreach (['before', 'after'] as $side) {
            if ($request->hasFile("{$side}_photo")) {
                $replaced[] = $result->{"{$side}_path"};
                $result->{"{$side}_path"} = $photos->store($request->file("{$side}_photo"));
            }
        }

        $result->save();
        // Foto única: o arquivo antigo (e a cópia leve do site) só sai do disco se nenhum dos lados ainda usa ele.
        $removed = array_diff($replaced, [$result->before_path, $result->after_path]);
        Storage::disk(Result::DISK)->delete([...$removed, ...array_map(PrivatePhoto::siteVariantPath(...), $removed)]);

        if ($result->wasChanged()) {
            $audit->record(AuditEvent::ResultUpdated, $result, array_keys($audit->changesOf($result)));
        }

        return redirect()->route('admin.results.show', $result)->with('status', 'Antes/depois atualizado.');
    }

    /**
     * Exclusão definitiva: apaga também as fotos e o termo do disco.
     */
    public function destroy(Result $result, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $result);

        $audit->record(AuditEvent::ResultDeleted, properties: ['result_id' => $result->id, 'student_id' => $result->student_id]);
        $result->delete();

        return redirect()->route('admin.results.index')->with('status', 'Antes/depois e arquivos excluídos.');
    }

    /**
     * Foto de antes, de depois ou o termo assinado — só para quem está logado no painel.
     */
    public function file(Result $result, string $file): StreamedResponse
    {
        Gate::authorize('view', $result);

        $path = match ($file) {
            'antes' => $result->before_path,
            'depois' => $result->after_path,
            'termo' => $result->authorization_path,
            default => null,
        };

        abort_if($path === null || ! Storage::disk(Result::DISK)->exists($path), 404);

        return Storage::disk(Result::DISK)->response($path, headers: [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Disposition' => 'inline',
        ]);
    }

    /**
     * Termo de autorização pronto para imprimir (texto das Configurações).
     */
    public function term(Result $result, Settings $settings): View
    {
        Gate::authorize('view', $result);

        $name = $result->student?->name ?? $result->display_name;

        return view('admin.results.term', [
            'result' => $result,
            'name' => $name,
            'text' => str_replace('{nome}', $name, (string) $settings->get('compliance.image_authorization_term')),
            'company' => $settings->get('company.name'),
        ]);
    }

    /**
     * @return Collection<int, Student>
     */
    private function students(): Collection
    {
        return Student::query()->orderBy('name')->get(['id', 'name']);
    }
}

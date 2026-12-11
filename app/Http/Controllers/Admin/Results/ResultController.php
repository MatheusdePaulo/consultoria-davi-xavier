<?php

namespace App\Http\Controllers\Admin\Results;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Services\Settings;
use App\Domain\Core\Support\ComplianceWords;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\PrivatePhoto;
use App\Domain\Results\Support\ResultComposer;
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
use Throwable;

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

    public function store(ResultRequest $request, PrivatePhoto $photos, ResultComposer $composer, AuditLogger $audit): RedirectResponse
    {
        $result = new Result([
            ...$request->safe()->only(['student_id', 'display_name', 'period_label', 'caption']),
            'created_by' => $request->user()->id,
        ]);

        // Sem a foto "depois", a de "antes" traz as duas juntas: as duas posições apontam para o mesmo arquivo.
        $result->before_path = $this->storePhoto($request, 'before_photo', $photos);
        $result->after_path = $this->storePhoto($request, 'after_photo', $photos) ?? $result->before_path;
        $result->second_before_path = $this->storePhoto($request, 'second_before_photo', $photos);
        $result->second_after_path = $this->storePhoto($request, 'second_after_photo', $photos) ?? $result->second_before_path;
        $this->applyCombinedLayout($request, $result);
        $result->save();

        $audit->record(AuditEvent::ResultCreated, $result, ['student_id' => $result->student_id]);

        return $this->toFraming($result, $composer, 'Antes/depois salvo como rascunho. Confira o enquadramento e salve.');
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

    public function update(ResultRequest $request, Result $result, PrivatePhoto $photos, ResultComposer $composer, AuditLogger $audit): RedirectResponse
    {
        $result->fill($request->safe()->only(['student_id', 'display_name', 'period_label', 'caption']));
        $previous = array_values($result->photoPaths());

        foreach ([['before', 'after'], ['second_before', 'second_after']] as [$beforeSlot, $afterSlot]) {
            $wasCombined = $result->{"{$beforeSlot}_path"} !== null && $result->{"{$beforeSlot}_path"} === $result->{"{$afterSlot}_path"};
            $newBefore = $this->storePhoto($request, "{$beforeSlot}_photo", $photos);
            $newAfter = $this->storePhoto($request, "{$afterSlot}_photo", $photos);

            $result->{"{$beforeSlot}_path"} = $newBefore ?? $result->{"{$beforeSlot}_path"};
            // Era uma imagem com as duas fotos juntas e veio só a nova "antes": continua junta.
            $result->{"{$afterSlot}_path"} = $newAfter ?? ($wasCombined && $newBefore !== null ? $newBefore : $result->{"{$afterSlot}_path"});
        }

        if ($request->boolean('remove_second_row') && ! $request->hasFile('second_before_photo')) {
            $result->second_before_path = null;
            $result->second_after_path = null;
        } elseif ($result->second_before_path !== null && $result->second_after_path === null) {
            $result->second_after_path = $result->second_before_path;   // 2º ângulo novo, com as duas fotos juntas
        }

        $this->applyCombinedLayout($request, $result);
        $photosChanged = $result->isDirty(array_map(fn (string $slot): string => "{$slot}_path", Result::SLOTS));
        $result->save();

        // Foto única: o arquivo antigo (e a cópia leve do site) só sai do disco se nenhuma posição ainda usa ele.
        $removed = array_values(array_diff($previous, $result->photoPaths()));
        Storage::disk(Result::DISK)->delete([...$removed, ...array_map(PrivatePhoto::siteVariantPath(...), $removed)]);

        if ($result->wasChanged()) {
            $audit->record(AuditEvent::ResultUpdated, $result, array_keys($audit->changesOf($result)));
        }

        if ($photosChanged || $result->composite_path === null) {
            return $this->toFraming($result, $composer, 'Fotos trocadas. Confira o novo enquadramento e salve.');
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
            'antes-2' => $result->second_before_path,
            'depois-2' => $result->second_after_path,
            'montagem' => $result->composite_path,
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
     * Monta pelo centro (rápido, no servidor) e leva para a tela de enquadramento, onde a detecção de pose
     * ajusta zoom e alinhamento. Se a montagem falhar, as fotos originais continuam salvas.
     */
    private function toFraming(Result $result, ResultComposer $composer, string $message): RedirectResponse
    {
        try {
            $composer->initialize($result);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('admin.results.show', $result)
                ->with('status', 'Fotos salvas, mas não consegui montar a imagem padronizada. Tente "Enquadramento" de novo ou troque as fotos.');
        }

        return redirect()->route('admin.results.framing.edit', $result)->with('status', $message);
    }

    /**
     * Imagem de "antes" com as fotos juntas: "grid" = 4 fotos (as posições do 2º ângulo usam o mesmo arquivo),
     * "pair" = 2 fotos (desfaz a grade, se era).
     */
    private function applyCombinedLayout(ResultRequest $request, Result $result): void
    {
        $layout = $request->validated('combined_layout');

        if ($result->before_path !== $result->after_path || $layout === null || $request->hasFile('second_before_photo')) {
            return;
        }

        $sharesFile = $result->second_before_path === $result->before_path;

        if ($layout === 'grid') {
            $result->second_before_path = $result->before_path;
            $result->second_after_path = $result->before_path;
        } elseif ($sharesFile) {
            $result->second_before_path = null;
            $result->second_after_path = null;
        }
    }

    private function storePhoto(ResultRequest $request, string $field, PrivatePhoto $photos): ?string
    {
        return $request->hasFile($field) ? $photos->store($request->file($field), maxSide: PrivatePhoto::RESULT_MAX_SIDE) : null;
    }

    /**
     * @return Collection<int, Student>
     */
    private function students(): Collection
    {
        return Student::query()->orderBy('name')->get(['id', 'name']);
    }
}

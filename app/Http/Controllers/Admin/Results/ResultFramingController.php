<?php

namespace App\Http\Controllers\Admin\Results;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\ResultComposer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Results\ResultFramingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

/**
 * Enquadramento do antes/depois: o navegador detecta o corpo (MediaPipe, a foto não sai do computador),
 * iguala zoom e alinhamento e mostra a prévia; o Davi aprova ou ajusta e o servidor monta a imagem final.
 */
class ResultFramingController extends Controller
{
    /** Nome de cada posição na rota do arquivo (painel). */
    private const FILE_KEYS = ['before' => 'antes', 'after' => 'depois', 'second_before' => 'antes-2', 'second_after' => 'depois-2'];

    public function edit(Result $result, ResultComposer $composer): View|RedirectResponse
    {
        Gate::authorize('update', $result);

        if ($result->composition === null) {
            try {
                $composer->initialize($result);
            } catch (Throwable $exception) {
                report($exception);

                return redirect()->route('admin.results.show', $result)->with('status', 'Não consegui abrir as fotos para montar. Troque as fotos em "Editar".');
            }
        }

        return view('admin.results.framing', [
            'result' => $result,
            'framing' => [
                'width' => ResultComposer::WIDTH,
                'height' => ResultComposer::HEIGHT,
                'maxUpscale' => ResultComposer::MAX_UPSCALE,
                'softUpscale' => ResultComposer::SOFT_UPSCALE,
                'cells' => ResultComposer::cells($result->hasSecondRow()),
                'composition' => $result->composition,
                'images' => collect($result->photoPaths())
                    ->map(fn (string $path, string $slot): string => route('admin.results.file', [$result, self::FILE_KEYS[$slot]]))
                    ->all(),
            ],
        ]);
    }

    public function update(ResultFramingRequest $request, Result $result, ResultComposer $composer, AuditLogger $audit): RedirectResponse
    {
        try {
            $warnings = $composer->apply($result, $request->validated('cells'));
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['composition' => 'Não consegui montar a imagem. As fotos originais estão guardadas; tente de novo.']);
        }

        $audit->record(AuditEvent::ResultUpdated, $result, ['enquadramento']);

        return redirect()->route('admin.results.show', $result)
            ->with('status', 'Enquadramento salvo. A imagem padronizada (1095×795) está pronta.')
            ->with('framing_warnings', $warnings);
    }
}

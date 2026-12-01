<?php

namespace App\Http\Controllers\Admin\Metrics;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Metrics\Import\ImportLegacyMonth;
use App\Domain\Metrics\Import\LegacySpreadsheetReader;
use App\Domain\Metrics\Models\DailyEntry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Metrics\ImportSpreadsheetRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

/**
 * Importador da planilha antiga em dois passos: envio → pré-visualização → confirmar.
 * O arquivo fica no disco privado (storage/app/private/imports) só entre os dois passos.
 */
class MetricsImportController extends Controller
{
    private const DIRECTORY = 'imports';

    public function store(ImportSpreadsheetRequest $request, LegacySpreadsheetReader $reader): View|RedirectResponse
    {
        $token = Str::random(40);
        $path = $request->file('file')->storeAs(self::DIRECTORY, "{$token}.xlsx", 'local');

        try {
            $months = $reader->read(Storage::disk('local')->path($path), $request->integer('year') ?: null, $request->integer('month') ?: null);
        } catch (RuntimeException $exception) {
            Storage::disk('local')->delete($path);

            return back()->withErrors(['file' => $exception->getMessage()]);
        } catch (Throwable) {
            Storage::disk('local')->delete($path);

            return back()->withErrors(['file' => 'Não foi possível ler a planilha. Confira se é o arquivo .xlsx de acompanhamento mensal.']);
        }

        return view('admin.automation.import-preview', [
            'months' => $months,
            'token' => $token,
            'year' => $request->integer('year') ?: null,
            'month' => $request->integer('month') ?: null,
            'existing' => collect($months)->mapWithKeys(fn ($month): array => [
                $month->month->format('Y-m') => DailyEntry::query()
                    ->whereBetween('date', [$month->month->startOfDay(), $month->month->endOfMonth()->endOfDay()])
                    ->count(),
            ]),
        ]);
    }

    public function update(Request $request, LegacySpreadsheetReader $reader, ImportLegacyMonth $import, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $data = $request->validate([
            'token' => ['required', 'string', 'alpha_num', 'size:40'],
            'year' => ['nullable', 'integer', 'between:2020,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);

        $path = self::DIRECTORY."/{$data['token']}.xlsx";

        if (! Storage::disk('local')->exists($path)) {
            return redirect()->route('admin.automation.edit')->withErrors(['file' => 'O arquivo expirou. Envie a planilha de novo.']);
        }

        try {
            $months = $reader->read(Storage::disk('local')->path($path), $data['year'] ?? null, $data['month'] ?? null);
            $summary = [];

            foreach ($months as $month) {
                $result = $import->handle($month, $request->user());
                $summary[] = "{$month->sheetName}: {$result['days']} dia(s), {$result['leads_created']} lead(s) novo(s)";
                $audit->record(AuditEvent::MetricsImported, properties: ['month' => $month->month->format('Y-m')] + $result);
            }
        } finally {
            Storage::disk('local')->delete($path);
        }

        $first = $months[0]->month;

        return redirect()->route('admin.dashboard', ['mes' => $first->format('Y-m')])
            ->with('status', 'Planilha importada — '.implode(' · ', $summary).'.');
    }
}

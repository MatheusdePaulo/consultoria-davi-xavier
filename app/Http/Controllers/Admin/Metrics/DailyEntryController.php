<?php

namespace App\Http\Controllers\Admin\Metrics;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Support\Money;
use App\Domain\Metrics\Models\DailyEntry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Metrics\UpdateDailyEntryRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Registro do dia: lançamento rápido do que não vem do funil, editável por dia.
 */
class DailyEntryController extends Controller
{
    private const RECENT_DAYS = 14;

    public function edit(Request $request): View
    {
        $date = $this->dateFrom($request->query('data'));
        $entry = DailyEntry::query()->whereDate('date', $date->toDateString())->first();

        $since = CarbonImmutable::today()->subDays(self::RECENT_DAYS - 1);
        $recent = DailyEntry::query()
            ->whereDate('date', '>=', $since->toDateString())
            ->orderByDesc('date')
            ->get()
            ->keyBy(fn (DailyEntry $entry): string => $entry->date->toDateString());

        // Aviso: dias passados (até ontem, últimos 7) sem nenhum lançamento.
        $missing = collect(range(1, 7))
            ->map(fn (int $daysAgo): CarbonImmutable => CarbonImmutable::today()->subDays($daysAgo))
            ->reject(fn (CarbonImmutable $day): bool => $recent->has($day->toDateString()))
            ->values();

        return view('admin.daily-entries.edit', [
            'date' => $date,
            'entry' => $entry,
            'recentDays' => collect(range(0, self::RECENT_DAYS - 1))->map(fn (int $daysAgo): CarbonImmutable => CarbonImmutable::today()->subDays($daysAgo)),
            'recent' => $recent,
            'missing' => $missing,
            'canSeeMoney' => $request->user()->can('access-finance'),
        ]);
    }

    public function update(UpdateDailyEntryRequest $request, string $date, AuditLogger $audit): RedirectResponse
    {
        $day = $this->dateFrom($date);
        abort_if($day->isFuture(), 422, 'Não dá para lançar um dia que ainda não chegou.');

        $entry = DailyEntry::query()->whereDate('date', $day->toDateString())->first() ?? new DailyEntry(['date' => $day->toDateString()]);
        $entry->fill([
            'welcomes' => $request->integer('welcomes'),
            'responses' => $request->integer('responses'),
            'notes' => $request->validated('notes'),
            'updated_by' => $request->user()->id,
        ]);

        if ($request->user()->can('access-finance')) {
            $entry->cash_revenue_cents = Money::parse($request->validated('cash_revenue'));
        }

        $entry->save();
        $audit->record(AuditEvent::DailyEntrySaved, $entry, ['date' => $day->toDateString()]);

        return redirect()->route('admin.daily-entries.edit', ['data' => $day->toDateString()])
            ->with('status', 'Registro de '.$day->format('d/m/Y').' salvo.');
    }

    private function dateFrom(mixed $value): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4))) {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value);
        }

        return CarbonImmutable::today();
    }
}

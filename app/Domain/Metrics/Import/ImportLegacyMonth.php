<?php

namespace App\Domain\Metrics\Import;

use App\Domain\Leads\Actions\CreateLead;
use App\Domain\Leads\Enums\LeadPotential;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Support\Phone;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Models\DailyEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Grava um mês da planilha antiga. É idempotente: importar o mesmo mês de novo substitui os números
 * daquele mês e não duplica leads (mesmo telefone ou, sem telefone, mesmo nome).
 */
class ImportLegacyMonth
{
    public function __construct(private CreateLead $createLead) {}

    /**
     * @return array{days: int, leads_created: int, leads_skipped: int}
     */
    public function handle(LegacyMonth $month, ?User $actor = null): array
    {
        return DB::transaction(function () use ($month, $actor): array {
            $days = 0;

            foreach ($month->days as $date => $values) {
                $entry = DailyEntry::query()->whereDate('date', $date)->first() ?? new DailyEntry(['date' => $date]);

                $entry->fill([
                    'welcomes' => $values[Metric::Welcomes->value],
                    'responses' => $values[Metric::Responses->value],
                    'cash_revenue_cents' => $values[Metric::CashRevenue->value],
                    'legacy_scheduled' => $values[Metric::Scheduled->value],
                    'legacy_attended' => $values[Metric::Attended->value],
                    'legacy_no_shows' => $values[Metric::NoShows->value],
                    'legacy_sales_new' => $values[Metric::SalesNew->value],
                    'legacy_sales_follow_up' => $values[Metric::SalesFollowUp->value],
                    'legacy_gross_revenue_cents' => $values[Metric::GrossRevenue->value],
                    'imported' => true,
                    'updated_by' => $actor?->getKey(),
                ]);

                if ($entry->exists || array_filter($values) !== []) {
                    $entry->save();
                    $days++;
                }
            }

            [$created, $skipped] = $this->importLeads($month, $actor);

            return ['days' => $days, 'leads_created' => $created, 'leads_skipped' => $skipped];
        });
    }

    /**
     * Leads da tabela "Fechamento/FUP" entram na etapa FUP, com origem "Outro".
     *
     * @return array{int, int}
     */
    private function importLeads(LegacyMonth $month, ?User $actor): array
    {
        $created = 0;
        $skipped = 0;

        foreach ($month->leads as $row) {
            $phone = Phone::normalize($row['phone']);
            $exists = $phone !== null
                ? Lead::query()->where('phone', $phone)->exists()
                : Lead::query()->where('name', $row['name'])->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            $this->createLead->handle([
                'name' => $row['name'],
                'phone' => $phone,
                'instagram' => $row['instagram'],
                'potential' => $row['potential'] !== null ? LeadPotential::fromLabel($row['potential']) : null,
                'next_step' => $row['next_step'],
                'objection' => $row['objection'],
                'source' => LeadSource::Other,
                'notes' => "Importado da planilha ({$month->sheetName}).",
            ], LeadStage::FollowUp, $actor, $month->month->endOfMonth()->setTime(12, 0));

            $created++;
        }

        return [$created, $skipped];
    }
}

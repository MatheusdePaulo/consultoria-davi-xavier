<?php

namespace Database\Seeders;

use App\Domain\Leads\Actions\ChangeLeadStage;
use App\Domain\Leads\Actions\CreateLead;
use App\Domain\Leads\Actions\RegisterSale;
use App\Domain\Leads\Enums\LeadPotential;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Models\DailyEntry;
use App\Domain\Metrics\Models\MonthlyGoal;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Funil de EXEMPLO (mês atual e anterior) para navegar no painel. Todos os leads levam "(exemplo)" no nome.
 * Sempre o mesmo resultado (gerador aleatório com semente fixa).
 */
class DemoFunnelSeeder extends Seeder
{
    public function run(CreateLead $createLead, ChangeLeadStage $changeStage, RegisterSale $registerSale): void
    {
        mt_srand(2026);
        $owner = User::query()->where('email', 'davi@exemplo.test')->first();
        $today = CarbonImmutable::today();
        $names = ['Ana', 'Bruno', 'Carla', 'Diego', 'Elisa', 'Fábio', 'Gabi', 'Heitor', 'Iara', 'João', 'Karen', 'Lucas', 'Marina', 'Nina', 'Otávio', 'Paula', 'Rafa', 'Sara', 'Tiago', 'Vitória'];
        $path = [LeadStage::Welcomed, LeadStage::Responded, LeadStage::Scheduled, LeadStage::Attended];

        foreach ([$today->subMonthNoOverflow()->startOfMonth(), $today->startOfMonth()] as $monthIndex => $month) {
            $lastDay = $month->isSameMonth($today) ? $today->day : $month->daysInMonth;

            foreach ($names as $index => $name) {
                $day = $month->setDay(mt_rand(1, max(1, $lastDay - 3)))->setTime(10, 0);
                $lead = $createLead->handle([
                    'name' => "{$name} (exemplo ".($monthIndex + 1).')',
                    'phone' => '+55859'.str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
                    'source' => LeadSource::cases()[$index % 5],
                    'potential' => LeadPotential::cases()[$index % 3],
                ], LeadStage::Welcomed, $owner, $day);

                $depth = mt_rand(0, count($path));
                foreach (array_slice($path, 1, $depth) as $step => $stage) {
                    $day = $day->addDays(mt_rand(0, 1));
                    if ($day->gt($today)) {
                        break;
                    }
                    $changeStage->handle($lead, $stage, $owner, $day);

                    if ($stage === LeadStage::Scheduled && mt_rand(1, 5) === 1) {
                        $changeStage->handle($lead, LeadStage::NoShow, $owner, $day);
                        break;
                    }
                }

                if ($lead->stage === LeadStage::Attended) {
                    $roll = mt_rand(1, 3);
                    if ($roll === 1) {
                        $registerSale->handle($lead, 320000, $day->min($today), $owner);
                    } elseif ($roll === 2) {
                        $changeStage->handle($lead, LeadStage::FollowUp, $owner, $day);
                        $lead->update(['next_followup_at' => $today->addDays(mt_rand(-2, 5)), 'next_step' => 'Retomar conversa', 'objection' => 'Momento financeiro']);
                        if (mt_rand(0, 1) === 1 && $day->addDays(3)->lte($today)) {
                            $registerSale->handle($lead, 320000, $day->addDays(3), $owner);
                        }
                    }
                }
            }

            for ($day = 1; $day <= $lastDay; $day++) {
                DailyEntry::create([
                    'date' => $month->setDay($day)->toDateString(),
                    'welcomes' => mt_rand(0, 6),
                    'responses' => mt_rand(0, 3),
                    'cash_revenue_cents' => mt_rand(1, 6) === 1 ? 160000 : 0,
                    'notes' => 'Exemplo',
                ]);
            }
        }

        foreach ([Metric::Welcomes->value => 120, Metric::Scheduled->value => 20, Metric::SalesNew->value => 6, Metric::CashRevenue->value => 1500000] as $metric => $target) {
            MonthlyGoal::create(['month' => $today->startOfMonth()->toDateString(), 'metric' => $metric, 'target' => $target]);
        }
    }
}

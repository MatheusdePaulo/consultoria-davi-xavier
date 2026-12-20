<?php

namespace Database\Seeders;

use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Enums\PaymentTerms;
use App\Domain\Leads\Models\Lead;
use App\Domain\Marketing\Enums\PostChannel;
use App\Domain\Marketing\Enums\PostStatus;
use App\Domain\Marketing\Enums\ReviewSource;
use App\Domain\Marketing\Enums\ReviewStatus;
use App\Domain\Marketing\Models\MarketingPost;
use App\Domain\Marketing\Models\Review;
use App\Domain\Results\Enums\AuthorizationStatus;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Domain\Students\Actions\StartMembership;
use App\Domain\Students\Enums\PaymentMethod;
use App\Domain\Students\Enums\StudentStatus;
use App\Domain\Students\Models\Plan;
use App\Domain\Students\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Alunos, resultados, calendário de conteúdo e avaliações de EXEMPLO (Fases 3 a 5).
 * Depende do DemoFunnelSeeder (usa os leads com venda). Sempre o mesmo resultado.
 */
class DemoStudentsSeeder extends Seeder
{
    public function run(StartMembership $startMembership): void
    {
        mt_srand(2027);
        $owner = User::query()->where('email', 'davi@exemplo.test')->first();
        $today = CarbonImmutable::today();

        $yearPlan = Plan::create(['name' => 'Projeto 12 meses', 'duration_months' => 12, 'price_cents' => 360000, 'installments' => 12, 'is_active' => true]);
        $shortPlan = Plan::create(['name' => 'Projeto 3 meses', 'duration_months' => 3, 'price_cents' => 120000, 'installments' => 3, 'is_active' => true]);

        // Leads com venda viram alunos, com períodos começando em datas diferentes (uns perto de renovar).
        $students = Lead::query()->where('stage', LeadStage::Won)->orderBy('id')->get()->map(function (Lead $lead, int $index) use ($startMembership, $yearPlan, $shortPlan, $owner, $today): Student {
            $student = Student::create([
                ...$lead->only(['name', 'phone', 'email', 'instagram']),
                'lead_id' => $lead->id,
                'goal' => ['Ganhar massa', 'Mais disposição', 'Rotina de alimentação', 'Voltar a treinar com constância'][$index % 4],
                'status' => $index % 9 === 8 ? StudentStatus::Paused : StudentStatus::Active,
            ]);

            $plan = $index % 3 === 0 ? $shortPlan : $yearPlan;
            $startsOn = $plan === $shortPlan ? $today->subDays(mt_rand(60, 95)) : $today->subDays(mt_rand(5, 300));
            $membership = $startMembership->handle($student, $plan, $startsOn, $plan->price_cents, PaymentTerms::Installments, PaymentMethod::Pix, $plan->installments, $startsOn, true, $owner);

            // Parcelas vencidas: quase todas pagas no dia; algumas ficam em atraso.
            foreach ($membership->payments()->where('installment', '>', 1)->where('due_on', '<', $today)->get() as $payment) {
                if (mt_rand(1, 7) !== 1) {
                    $payment->update(['paid_on' => $payment->due_on, 'method' => PaymentMethod::cases()[mt_rand(0, 2)], 'received_by' => $owner?->id]);
                }
            }

            return $student;
        });

        $this->results($students->take(4)->values(), $owner);
        $this->posts($today, $owner);
        $this->reviews($students);
    }

    /**
     * @param  Collection<int, Student>  $students
     */
    private function results($students, ?User $owner): void
    {
        foreach ($students as $index => $student) {
            $authorized = $index < 3;

            Result::forceCreate([
                'student_id' => $student->id,
                'display_name' => Str::before($student->name, ' (').' (exemplo)',
                'period_label' => [12, 16, 20, 24][$index].' semanas',
                'caption' => 'Mais constância na rotina e nas refeições.',
                'before_path' => $this->placeholder('ANTES', 40 + $index * 10),
                'after_path' => $this->placeholder('DEPOIS', 120 + $index * 10),
                'status' => $index < 2 ? ResultStatus::Approved : ResultStatus::Draft,
                'authorization' => $authorized ? AuthorizationStatus::Granted : AuthorizationStatus::Pending,
                'authorized_at' => $authorized ? now()->subDays(10) : null,
                'authorization_path' => $authorized ? $this->placeholder('TERMO', 200) : null,
                'created_by' => $owner?->id,
            ]);
        }
    }

    private function posts(CarbonImmutable $today, ?User $owner): void
    {
        $titles = [
            'Rotina da manhã em 3 passos', 'Mito ou verdade: comer à noite', 'Bastidores do acompanhamento', 'Pergunta da semana',
            'Antes/depois da Ana', 'Lista de mercado prática', 'Como manter a constância', 'Live: dúvidas do mês',
            'Erro comum no fim de semana', 'Depoimento de aluno', 'Resultado garantido em 30 dias',
        ];

        foreach ($titles as $index => $title) {
            $date = $today->startOfMonth()->addDays(min($index * 3, $today->daysInMonth - 1));

            MarketingPost::create([
                'title' => $title,
                'channel' => [PostChannel::Reels, PostChannel::Feed, PostChannel::Stories][$index % 3],
                'status' => match (true) {
                    $date->lt($today) => PostStatus::Published,
                    $date->lte($today->addDays(4)) => PostStatus::Scheduled,
                    $index % 2 === 0 => PostStatus::Producing,
                    default => PostStatus::Idea,
                },
                'scheduled_on' => $date,
                'caption' => 'Texto de exemplo para o post.',
                'created_by' => $owner?->id,
            ]);
        }
    }

    /**
     * @param  Collection<int, Student>  $students
     */
    private function reviews($students): void
    {
        $bodies = [
            'O acompanhamento mudou minha relação com a comida. Me sinto com muito mais energia no dia a dia.',
            'Atencioso, responde rápido e explica tudo. Recomendo demais!',
            'Achei que não ia conseguir manter, mas com o suporte semanal ficou fácil.',
            'Gostei muito do material e das dicas práticas para a rotina corrida.',
            'Bom acompanhamento, só queria mais horários para conversar.',
        ];

        foreach ($students->take(count($bodies))->values() as $index => $student) {
            $review = new Review([
                'student_id' => $student->id,
                'author_name' => Str::before($student->name, ' (').' (exemplo)',
                'rating' => [5, 5, 5, 4, 4][$index],
                'body' => $bodies[$index],
                'source' => ReviewSource::cases()[$index % 3],
                'received_on' => now()->subDays($index * 6),
            ]);
            $review->authorized_at = $index < 3 ? now()->subDays($index * 6) : null;
            $review->status = $index < 2 ? ReviewStatus::Approved : ReviewStatus::Pending;
            $review->save();
        }
    }

    /**
     * Imagem lisa com um rótulo, no lugar de uma foto real.
     */
    private function placeholder(string $label, int $shade): string
    {
        $image = imagecreatetruecolor(600, 800);
        imagefill($image, 0, 0, imagecolorallocate($image, $shade, (int) ($shade / 3), (int) ($shade / 3)));
        imagestring($image, 5, 260, 390, $label, imagecolorallocate($image, 255, 255, 255));

        ob_start();
        imagejpeg($image, null, 80);
        $path = 'results/demo-'.Str::random(20).'.jpg';
        Storage::disk(Result::DISK)->put($path, (string) ob_get_clean());

        return $path;
    }
}

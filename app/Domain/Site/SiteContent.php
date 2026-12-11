<?php

namespace App\Domain\Site;

use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Support\Phone;
use App\Domain\Marketing\Enums\ReviewStatus;
use App\Domain\Marketing\Models\Review;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use Illuminate\Support\Collection;

/**
 * O que a landing puxa do painel. O visual das seções não muda: só os dados.
 *   - WhatsApp do Davi (Configurações);
 *   - antes/depois APROVADOS e com termo assinado (Resultados);
 *   - depoimentos APROVADOS e autorizados (Avaliações) e o resumo das notas.
 */
class SiteContent
{
    public function __construct(private Settings $settings) {}

    public function whatsappUrl(): string
    {
        $digits = Phone::digits((string) $this->settings->get('company.whatsapp'));

        return $digits === '' ? '#' : "https://wa.me/{$digits}";
    }

    /**
     * Quem é o responsável pelo site (páginas legais), de Configurações → Empresa.
     *
     * @return array{name: string, owner: string, cnpj: string, email: string, whatsapp: string}
     */
    public function company(): array
    {
        return [
            'name' => (string) $this->settings->get('company.name'),
            'owner' => (string) $this->settings->get('company.owner_name'),
            'cnpj' => (string) $this->settings->get('company.cnpj'),
            'email' => (string) $this->settings->get('company.email'),
            'whatsapp' => $this->whatsappUrl(),
        ];
    }

    /**
     * No formato da lista da seção Resultados. Com a imagem padronizada (1095×795, a mesma proporção do card),
     * vai uma imagem só ("unica"); sem ela, o formato antigo (x2 = antes | depois).
     *
     * @return list<array{label: string, layout: string, images: list<string>, tempo: ?string}>
     */
    public function results(): array
    {
        if (! $this->settings->get('site.show_results')) {
            return [];
        }

        return Result::query()
            ->where('status', ResultStatus::Approved)
            ->whereNotNull('authorized_at')
            ->where('authorization', 'granted')
            ->latest('authorized_at')
            ->oldest('id')
            ->limit(12)
            ->get()
            ->map(fn (Result $result): array => [
                'label' => $result->display_name,
                'layout' => $result->composite_path !== null || $result->isSinglePhoto() ? 'unica' : 'x2',
                'images' => match (true) {
                    $result->composite_path !== null => [route('site.results.photo', [$result, 'montagem'])],
                    $result->isSinglePhoto() => [route('site.results.photo', [$result, 'antes'])],
                    default => [route('site.results.photo', [$result, 'antes']), route('site.results.photo', [$result, 'depois'])],
                },
                'tempo' => $result->period_label,
            ])
            ->all();
    }

    /**
     * @return Collection<int, Review>
     */
    public function reviews(): Collection
    {
        if (! $this->settings->get('site.show_reviews')) {
            return collect();
        }

        return Review::query()->publishable()->orderByDesc('received_on')->limit(12)->get();
    }

    /**
     * Selo da seção Depoimentos: quantas avaliações e a nota média.
     * Conta TODAS as avaliações registradas, menos as ocultas (igual à "Nota média" do painel), e não só as
     * publicadas: o Davi aprova as que vão para o site, e contar só essas inflaria a média.
     * Só aparece com os depoimentos ligados no site e a partir de 3 avaliações.
     *
     * @return array{count: int, average: float}|null
     */
    public function reviewStats(): ?array
    {
        if (! $this->settings->get('site.show_reviews')) {
            return null;
        }

        $reviews = Review::query()->where('status', '!=', ReviewStatus::Hidden);
        $count = (clone $reviews)->count();

        if ($count < 3) {
            return null;
        }

        return ['count' => $count, 'average' => round((float) $reviews->avg('rating'), 1)];
    }
}

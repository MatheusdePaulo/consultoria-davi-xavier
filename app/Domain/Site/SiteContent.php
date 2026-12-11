<?php

namespace App\Domain\Site;

use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Support\Phone;
use App\Domain\Marketing\Models\Review;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use Illuminate\Support\Collection;

/**
 * O que a landing puxa do painel. O visual das seções não muda: só os dados.
 *   - WhatsApp do Davi (Configurações);
 *   - antes/depois APROVADOS e com termo assinado (Resultados);
 *   - depoimentos APROVADOS e autorizados (Avaliações).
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
     * No formato da lista da seção Resultados (layout x2 = antes | depois).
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
                'layout' => $result->isSinglePhoto() ? 'unica' : 'x2',
                'images' => $result->isSinglePhoto()
                    ? [route('site.results.photo', [$result, 'antes'])]
                    : [route('site.results.photo', [$result, 'antes']), route('site.results.photo', [$result, 'depois'])],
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
}

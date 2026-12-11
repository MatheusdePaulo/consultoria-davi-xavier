<?php

namespace App\Domain\Site;

use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Support\Phone;

/**
 * SEO das páginas públicas: URLs canônicas no domínio oficial (APP_URL), imagem de compartilhamento e JSON-LD.
 * Só entram dados confirmados: sem endereço, sem avaliações/estrelas e sem título profissional.
 */
class Seo
{
    public function __construct(private Settings $settings) {}

    /**
     * URL absoluta no domínio oficial, sem depender do host da requisição (www, domínio temporário...).
     */
    public function url(string $routeName): string
    {
        $path = route($routeName, [], false);

        return $this->base().($path === '/' ? '/' : $path);
    }

    /**
     * @return array{url: string, width: int, height: int}
     */
    public function ogImage(): array
    {
        $file = config('dxavier.seo.og_image');

        if (! is_file(public_path($file))) {
            $file = config('dxavier.seo.og_image_fallback');
        }

        [$width, $height] = getimagesize(public_path($file)) ?: [0, 0];

        return ['url' => $this->base().'/'.ltrim($file, '/'), 'width' => (int) $width, 'height' => (int) $height];
    }

    /**
     * Organization + Person + WebSite + WebPage (schema.org), pronto para <script type="application/ld+json">.
     */
    public function jsonLd(string $routeName, string $pageName, string $description): string
    {
        $base = $this->base();
        $instagram = $this->instagramUrl();
        $phone = Phone::normalize((string) $this->settings->get('company.whatsapp'));
        $pageUrl = $this->url($routeName);

        $organization = array_filter([
            '@type' => 'Organization',
            '@id' => $base.'/#organization',
            'name' => (string) $this->settings->get('company.name'),
            'url' => $base.'/',
            'logo' => $base.'/images/logo.png',
            'telephone' => $phone,
            'sameAs' => $instagram ? [$instagram] : null,
            'areaServed' => array_map(fn (string $city): array => [
                '@type' => 'City',
                'name' => $city,
                'containedInPlace' => ['@type' => 'State', 'name' => config('dxavier.seo.state')],
            ], config('dxavier.seo.areas_served')),
        ]);

        $graph = [
            $organization,
            array_filter([
                '@type' => 'Person',
                '@id' => $base.'/#davi',
                'name' => (string) $this->settings->get('company.owner_name'),
                'url' => $this->url('landing'),
                'worksFor' => ['@id' => $base.'/#organization'],
                'sameAs' => $instagram ? [$instagram] : null,
            ]),
            [
                '@type' => 'WebSite',
                '@id' => $base.'/#website',
                'name' => (string) $this->settings->get('company.name'),
                'url' => $base.'/',
                'inLanguage' => 'pt-BR',
                'publisher' => ['@id' => $base.'/#organization'],
            ],
            [
                '@type' => 'WebPage',
                '@id' => $pageUrl.'#webpage',
                'url' => $pageUrl,
                'name' => $pageName,
                'description' => $description,
                'inLanguage' => 'pt-BR',
                'isPartOf' => ['@id' => $base.'/#website'],
                'about' => ['@id' => $base.'/#organization'],
            ],
        ];

        return json_encode(['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
    }

    public function instagramUrl(): ?string
    {
        $handle = ltrim(trim((string) $this->settings->get('company.instagram')), '@');

        if ($handle === '') {
            return null;
        }

        return str_starts_with($handle, 'http') ? $handle : "https://www.instagram.com/{$handle}/";
    }

    private function base(): string
    {
        return rtrim((string) config('app.url'), '/');
    }
}

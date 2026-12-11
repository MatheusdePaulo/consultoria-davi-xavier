<?php

namespace Tests\Feature\Site;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://davixavierconsultoria.com.br']);
    }

    public function test_entry_and_landing_have_one_title_description_canonical_and_share_tags(): void
    {
        $pages = [
            'entrada' => ['https://davixavierconsultoria.com.br/', 'TEAM DXavier | Davi Xavier Consultoria'],
            'landing' => ['https://davixavierconsultoria.com.br/site', 'Acompanhamento Individual | TEAM DXavier – Ceará'],
        ];

        foreach ($pages as $route => [$canonical, $title]) {
            $html = $this->get(route($route))->assertOk()->getContent();

            $this->assertSame(1, substr_count($html, '<title>'), $route);
            $this->assertStringContainsString("<title>{$title}</title>", $html);
            $this->assertSame(1, substr_count($html, 'name="description"'), $route);
            $this->assertSame(1, substr_count($html, '<link rel="canonical" href="'.$canonical.'">'), $route);
            $this->assertStringContainsString('<meta name="robots" content="index, follow">', $html);
            $this->assertStringContainsString('<meta property="og:url" content="'.$canonical.'">', $html);
            $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
            $this->assertSame(1, substr_count($html, '<h1'), $route);
        }
    }

    public function test_structured_data_is_valid_and_has_no_invented_ratings_or_titles(): void
    {
        $html = $this->get(route('landing'))->getContent();

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match);
        $data = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $types = array_column($data['@graph'], '@type');

        $this->assertSame(['Organization', 'Person', 'WebSite', 'WebPage'], $types);
        $this->assertSame('+5585981288098', $data['@graph'][0]['telephone']);
        $this->assertSame(['https://www.instagram.com/davixavier.consultoria/'], $data['@graph'][0]['sameAs']);
        $this->assertSame(['Pindoretama', 'Cascavel'], array_column($data['@graph'][0]['areaServed'], 'name'));
        $this->assertStringNotContainsString('aggregateRating', $match[1]);
        $this->assertStringNotContainsString('jobTitle', $match[1]);
        $this->assertStringNotContainsString('address', $match[1]);
    }

    public function test_chat_and_panel_are_not_indexed(): void
    {
        $this->get(route('chatbot'))->assertSee('<meta name="robots" content="noindex, follow">', false)->assertDontSee('rel="canonical"', false);
        $this->get(route('chatbot.duvidas'))->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get(route('admin.login'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->actingAs(User::factory()->owner()->create())->get(route('admin.dashboard'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_sitemap_lists_only_public_indexable_pages_on_the_official_domain(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $urls = [];
        foreach ($xml->url as $url) {
            $urls[] = (string) $url->loc;
        }

        $this->assertContains('https://davixavierconsultoria.com.br/', $urls);
        $this->assertContains('https://davixavierconsultoria.com.br/site', $urls);
        $this->assertNotContains('https://davixavierconsultoria.com.br/chat', $urls);
        foreach ($urls as $url) {
            $this->assertStringNotContainsString('/painel', $url);
        }

        $this->assertStringContainsString('Sitemap: https://davixavierconsultoria.com.br/sitemap.xml', file_get_contents(public_path('robots.txt')));
    }

    public function test_hero_starts_the_journey_in_the_chat(): void
    {
        $this->get(route('landing'))
            ->assertSee('Comece sua jornada')
            ->assertSee('href="'.route('chatbot', ['de' => 'site']).'" class="btn-primary w-[332px]', false)
            ->assertDontSee('graduando em Nutrição');
    }
}

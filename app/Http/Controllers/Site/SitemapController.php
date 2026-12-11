<?php

namespace App\Http\Controllers\Site;

use App\Domain\Site\Seo;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * sitemap.xml com as páginas públicas indexáveis, no domínio oficial (APP_URL). Sem lastmod (não há data confiável).
 */
class SitemapController extends Controller
{
    /**
     * Rotas que entram no sitemap. O chat (noindex) e o painel ficam de fora.
     *
     * @var list<string>
     */
    private const ROUTES = ['entrada', 'landing', 'privacy', 'terms', 'privacy.request'];

    public function __invoke(Seo $seo): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach (self::ROUTES as $route) {
            $xml .= '  <url><loc>'.e($seo->url($route)).'</loc></url>'."\n";
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}

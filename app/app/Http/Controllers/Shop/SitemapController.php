<?php

namespace App\Http\Controllers\Shop;

use App\Services\WooCommerce\Catalog;
use App\Support\Seo;
use Illuminate\Http\Response;

class SitemapController
{
    public function sitemap(Catalog $catalog): Response
    {
        $paths = collect(['', 'katalog'])
            ->merge(array_keys(PageController::PAGES))
            ->merge($catalog->categories()->map(fn ($c) => "katalog?kategori=$c->slug"))
            ->merge($catalog->products()->map(fn ($p) => "produk/$p->slug"));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        foreach ($paths as $path) {
            foreach (['id', 'en'] as $locale) {
                $xml .= '<url><loc>'.e(Seo::url($path, $locale)).'</loc>';
                foreach (['id', 'en'] as $alternate) {
                    $xml .= '<xhtml:link rel="alternate" hreflang="'.$alternate.'" href="'.e(Seo::url($path, $alternate)).'"/>';
                }
                $xml .= "</url>\n";
            }
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        $lines = config('shop.indexable')
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /akun', 'Disallow: /checkout', 'Disallow: /keranjang', 'Disallow: /pesanan', 'Sitemap: '.Seo::url('sitemap.xml', 'id')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
    }
}

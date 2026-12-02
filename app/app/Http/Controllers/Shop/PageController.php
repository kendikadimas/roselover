<?php

namespace App\Http\Controllers\Shop;

use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class PageController
{
    /** path URL => kunci di lang/{locale}/pages.php */
    public const PAGES = [
        'tentang' => 'about',
        'kontak' => 'contact',
        'faq' => 'faq',
        'kebijakan/privasi' => 'privacy',
        'kebijakan/pengembalian' => 'returns',
        'kebijakan/pengiriman' => 'shipping',
    ];

    public function __invoke(string $page): Response
    {
        $content = (array) __("pages.$page");
        $path = (string) array_search($page, self::PAGES, true);

        return Inertia::render('shop/page', [
            'title' => $content['title'],
            'sections' => $content['sections'],
            'showContact' => $page === 'contact',
        ])->withViewData('seo', Seo::make($content['title'], $content['sections'][0]['body'], $path));
    }
}

<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CardProduct;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', 3600, function () {
            $urls = collect(['home', 'features', 'how-it-works', 'cards.index', 'calculator', 'travel-rewards', 'pricing', 'faq', 'about', 'contact',
                'privacy', 'terms', 'disclaimer', 'affiliate-disclosure'])->map(fn ($r) => ['loc' => route($r), 'lastmod' => null]);
            CardProduct::published()->where('is_demo', false)->get(['slug', 'updated_at'])->each(function ($c) use ($urls) {
                $urls->push(['loc' => route('cards.show', $c->slug), 'lastmod' => $c->updated_at?->toDateString()]);
            });

            return view('public.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /app/', 'Disallow: /'.config('trivcash.admin.path').'/', 'Disallow: /api/', 'Disallow: /login', 'Disallow: /register', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}

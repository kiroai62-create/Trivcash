<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ContentPage;
use App\Models\Faq;
use App\Models\Plan;
use App\Services\Billing\EntitlementService;
use App\Services\Billing\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('public.home');
    }

    public function show(Request $request): View
    {
        return view('public.'.$request->route()->defaults['page']);
    }

    /** Legal pages: an admin-published ContentPage overrides the built-in text. */
    public function legal(Request $request): View
    {
        $slug = $request->route()->defaults['page'];
        $data = Cache::remember("content_page.{$slug}", 300, fn () => ContentPage::where('slug', $slug)->where('is_published', true)->first()?->attributesToArray() ?? false);

        if ($data) {
            $page = (new ContentPage)->forceFill($data);

            return view('public.content-page', [
                'page' => $page,
                'html' => Str::markdown($page->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
            ]);
        }

        return view('public.legal.'.$slug);
    }

    public function pricing(SubscriptionService $billing): View
    {
        $plans = Plan::where('is_public', true)->with('entitlements')->orderBy('sort')->get();

        return view('public.pricing', [
            'plans' => $plans,
            'features' => EntitlementService::FEATURES,
            'paymentsAvailable' => $billing->paymentsAvailable(),
        ]);
    }

    public function faq(): View
    {
        $faqs = Faq::where('is_published', true)->orderBy('category')->orderBy('sort')->get()->groupBy('category');

        return view('public.faq', ['faqs' => $faqs]);
    }
}

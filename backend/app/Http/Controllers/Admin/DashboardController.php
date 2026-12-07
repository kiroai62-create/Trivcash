<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Integrations\IntegrationRegistry;
use App\Models;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(IntegrationRegistry $integrations): View
    {
        $warn = now()->subDays((int) config('trivcash.rules.stale_warning_days'));

        return view('admin.dashboard', [
            'stats' => [
                'Users' => Models\User::count(),
                'Verified users (7 days)' => Models\User::whereNotNull('email_verified_at')->where('created_at', '>=', now()->subDays(7))->count(),
                'Published card products' => Models\CardProduct::where('status', 'published')->count(),
                'Published rule versions' => Models\RewardRuleVersion::where('status', 'published')->count(),
                'Rules awaiting review' => Models\RewardRuleVersion::where('status', 'in_review')->count(),
                'Live offers' => Models\Offer::live()->count(),
                'Open support tickets' => Models\SupportTicket::whereNotIn('status', ['resolved', 'closed'])->count(),
                'Escalated tickets' => Models\SupportTicket::where('escalated', true)->whereNotIn('status', ['resolved', 'closed'])->count(),
            ],
            'stale' => [
                'rules' => Models\RewardRuleVersion::where('status', 'published')->where(fn ($q) => $q->whereNull('last_verified_at')->orWhere('last_verified_at', '<', $warn))->count(),
                'offers' => Models\Offer::where('status', 'active')->where(fn ($q) => $q->whereNull('last_verified_at')->orWhere('last_verified_at', '<', $warn))->count(),
                'transfers' => Models\TransferRule::where('status', 'active')->where(fn ($q) => $q->whereNull('last_verified_at')->orWhere('last_verified_at', '<', $warn))->count(),
            ],
            'failedJobs' => DB::table('failed_jobs')->count(),
            'pendingJobs' => DB::table('jobs')->count(),
            'heartbeat' => Models\JobHeartbeat::where('name', 'scheduler_heartbeat')->first(),
            'integrations' => $integrations->overview()->countBy('status'),
            'demoData' => Models\CardProduct::where('is_demo', true)->exists(),
        ]);
    }

    public function freshness(): View
    {
        $warnDays = (int) config('trivcash.rules.stale_warning_days');
        $blockDays = (int) config('trivcash.rules.stale_block_days');
        $warn = now()->subDays($warnDays);

        return view('admin.freshness', [
            'warnDays' => $warnDays,
            'blockDays' => $blockDays,
            'rules' => Models\RewardRuleVersion::with('rule.cardProduct')->where('status', 'published')
                ->where(fn ($q) => $q->whereNull('last_verified_at')->orWhere('last_verified_at', '<', $warn))->orderBy('last_verified_at')->limit(200)->get(),
            'products' => Models\CardProduct::where('status', 'published')->where(fn ($q) => $q->whereNull('last_verified_at')->orWhere('last_verified_at', '<', $warn))->orderBy('last_verified_at')->limit(200)->get(),
            'offers' => Models\Offer::where('status', 'active')->where(fn ($q) => $q->whereNull('last_verified_at')->orWhere('last_verified_at', '<', $warn))->orderBy('last_verified_at')->limit(200)->get(),
            'transfers' => Models\TransferRule::with('fromProgramme', 'toProgramme')->where('status', 'active')->where(fn ($q) => $q->whereNull('last_verified_at')->orWhere('last_verified_at', '<', $warn))->limit(200)->get(),
            'productsWithoutRules' => Models\CardProduct::where('status', 'published')->whereDoesntHave('rules.publishedVersion')->orderBy('name')->limit(200)->get(),
            'recentVerifications' => Models\SourceVerification::with('admin')->latest('verified_at')->limit(20)->get(),
        ]);
    }
}

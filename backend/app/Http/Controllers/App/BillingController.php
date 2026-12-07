<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\RefundRequest;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\EntitlementService;
use App\Services\Billing\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request, SubscriptionService $billing, EntitlementService $entitlements): View
    {
        $user = $request->user();

        return view('app.billing', [
            'subscription' => $user->activeSubscription(),
            'plan' => $entitlements->planFor($user),
            'entitlements' => $entitlements->summary($user),
            'plans' => Plan::where('is_public', true)->orderBy('sort')->get(),
            'payments' => $user->payments()->latest()->limit(24)->get(),
            'refunds' => $user->refundRequests()->latest()->get(),
            'paymentsAvailable' => $billing->paymentsAvailable(),
        ]);
    }

    public function checkout(Request $request, Plan $plan, SubscriptionService $billing): RedirectResponse
    {
        $request->validate(['accept_renewal_terms' => ['accepted']], ['accept_renewal_terms.accepted' => 'Please confirm you have read the price, tax and renewal terms.']);
        $url = $billing->startCheckout($request->user(), $plan);

        // Only redirect to the payment provider's hosted pages.
        $host = parse_url($url, PHP_URL_HOST) ?: '';
        abort_unless(str_starts_with($url, 'https://') && (str_ends_with($host, 'razorpay.com') || $host === 'rzp.io'), 502, 'Unexpected checkout address.');

        return redirect()->away($url);
    }

    public function cancel(Request $request, SubscriptionService $billing): RedirectResponse
    {
        $subscription = $request->user()->activeSubscription();
        abort_unless($subscription, 404);
        $billing->cancel($request->user(), $subscription);

        return back()->with('success', 'Your subscription will end on '.$subscription->current_period_end?->format('j M Y').'. You keep paid features until then.');
    }

    public function requestRefund(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'payment_id' => ['required', 'integer', Rule::exists('payments', 'id')->where('user_id', $user->id)->where('status', 'captured')],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        abort_if(RefundRequest::where('payment_id', $data['payment_id'])->whereIn('status', ['submitted', 'approved'])->exists(), 422, 'A refund request for this payment is already open.');

        $refund = new RefundRequest(['payment_id' => $data['payment_id'], 'reason' => $data['reason'], 'status' => 'submitted']);
        $refund->user_id = $user->id;
        $refund->save();
        $audit->log('billing.refund_requested', $refund, [], $user);

        return back()->with('success', 'Refund request submitted. Our team will review it and reply by email. '.config('trivcash.support.payment_response_time_text'));
    }
}

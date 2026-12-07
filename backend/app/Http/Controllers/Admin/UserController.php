<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Admins see account-level information only (status, counts, tickets, billing
 * status). Card holdings, balances and comparisons are not shown here; support
 * agents ask the user if they need specifics.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $users = User::query()
            ->when($q, fn ($w) => $w->where('email', 'like', '%'.addcslashes(mb_substr($q, 0, 120), '%_').'%')->orWhere('name', 'like', '%'.addcslashes(mb_substr($q, 0, 120), '%_').'%'))
            ->withCount(['cards', 'supportTickets'])
            ->latest()->paginate(30)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'q' => $q]);
    }

    public function show(Request $request, User $user, AuditLogger $audit): View
    {
        $audit->log('admin.user_viewed', $user);
        $user->loadCount(['cards', 'loyaltyAccounts', 'travelGoals', 'comparisons']);

        return view('admin.users.show', [
            'user' => $user,
            'subscription' => $user->activeSubscription(),
            'tickets' => $user->supportTickets()->latest()->limit(10)->get(),
            'deletion' => $user->pendingDeletion(),
            'canManage' => $request->user('admin')->hasPermission('users.manage'),
        ]);
    }

    public function suspend(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $user->forceFill(['status' => User::STATUS_SUSPENDED])->save();
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $audit->log('admin.user_suspended', $user, ['reason' => $request->input('reason')]);

        return back()->with('warning', 'User suspended and signed out everywhere.');
    }

    public function unsuspend(User $user, AuditLogger $audit): RedirectResponse
    {
        $user->forceFill(['status' => $user->pendingDeletion() ? User::STATUS_PENDING_DELETION : User::STATUS_ACTIVE])->save();
        $audit->log('admin.user_unsuspended', $user);

        return back()->with('success', 'User reinstated.');
    }
}

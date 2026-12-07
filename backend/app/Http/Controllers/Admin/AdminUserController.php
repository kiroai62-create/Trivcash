<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Role;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(): View
    {
        return view('admin.admins', [
            'admins' => Admin::with('roles')->orderBy('name')->get(),
            'roles' => Role::with('permissions')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191', 'unique:admins,email'],
            'password' => ['required', Password::min(14)->letters()->mixedCase()->numbers()->symbols()],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);
        $admin = Admin::create(['name' => $data['name'], 'email' => mb_strtolower($data['email']), 'password' => $data['password'], 'status' => 'active']);
        $admin->roles()->sync($data['roles']);
        $audit->log('admin.admin_created', $admin, ['roles' => $data['roles']]);

        return back()->with('success', 'Admin created. They must set up two-step verification on first sign-in.');
    }

    public function update(Request $request, Admin $admin, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
            'status' => ['required', 'in:active,disabled'],
            'reset_mfa' => ['nullable', 'boolean'],
        ]);
        $self = $request->user('admin');
        if ($admin->is($self) && ($data['status'] === 'disabled' || ! in_array(Role::where('key', 'super_admin')->value('id'), $data['roles'] ?? []))) {
            return back()->with('error', 'You cannot disable yourself or remove your own super admin role.');
        }
        DB::transaction(function () use ($admin, $data, $request) {
            $admin->forceFill(['status' => $data['status']])->save();
            $admin->roles()->sync($data['roles'] ?? []);
            if ($request->boolean('reset_mfa')) {
                $admin->forceFill(['mfa_secret' => null, 'mfa_recovery_codes' => null, 'mfa_confirmed_at' => null])->save();
            }
            // A disabled admin is signed out on their next request by AdminAuthenticate (status is checked every time).
        });
        $admin->flushPermissionCache();
        $audit->log('admin.admin_updated', $admin, $data);

        return back()->with('success', 'Admin updated.');
    }
}

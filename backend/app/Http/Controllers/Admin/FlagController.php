<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeatureFlag;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FlagController extends Controller
{
    public function index(): View
    {
        return view('admin.flags', ['flags' => FeatureFlag::orderBy('key')->get()]);
    }

    public function update(Request $request, FeatureFlag $flag, AuditLogger $audit): RedirectResponse
    {
        $flag->forceFill(['enabled' => $request->boolean('enabled'), 'updated_by_admin_id' => $request->user('admin')->id])->save();
        cache()->forget('feature_flags');
        $audit->log('admin.flag_changed', $flag, ['key' => $flag->key, 'enabled' => $flag->enabled]);

        return back()->with('success', "Flag {$flag->key} ".($flag->enabled ? 'enabled' : 'disabled').'.');
    }
}

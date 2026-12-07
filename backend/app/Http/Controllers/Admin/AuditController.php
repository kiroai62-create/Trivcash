<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:96'],
            'actor_type' => ['nullable', 'in:admin,user,system'],
            'actor_id' => ['nullable', 'integer'],
        ]);
        $logs = AuditLog::query()
            ->when($filters['action'] ?? null, fn ($q, $a) => $q->where('action', 'like', addcslashes($a, '%_').'%'))
            ->when($filters['actor_type'] ?? null, fn ($q, $t) => $q->where('actor_type', $t))
            ->when($filters['actor_id'] ?? null, fn ($q, $id) => $q->where('actor_id', $id))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.audit', ['logs' => $logs, 'filters' => $filters]);
    }
}

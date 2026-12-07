<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $p = $request->user()->notifications()->paginate(Present::perPage());

        return Present::page($p, fn ($n) => ['id' => $n->id, 'title' => $n->data['title'] ?? null, 'body' => $n->data['body'] ?? null, 'kind' => $n->data['kind'] ?? null,
            'read' => $n->read_at !== null, 'created_at' => Present::date($n->created_at)]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return Present::ok(['read' => true]);
    }
}

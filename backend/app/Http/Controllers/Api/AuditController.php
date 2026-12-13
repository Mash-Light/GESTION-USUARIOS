<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $r): JsonResponse
    {
        $q = AuditEvent::with('actor:id,name,username', 'subject:id,name,username')->latest('created_at');
        if ($r->filled('event')) {
            $q->where('event', $r->string('event'));
        }

        return response()->json($q->paginate(min(100, max(10, $r->integer('per_page', 30)))));
    }
}

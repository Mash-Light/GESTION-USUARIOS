<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Services\DashboardActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $stats = DB::getDriverName() === 'mysql'
            ? DB::select('CALL sp_dashboard_summary(?)', [now()->subMinutes(config('session.lifetime'))->timestamp])[0]
            : (object) [
                'total_users' => DB::table('users')->whereNull('deleted_at')->count(),
                'total_people' => DB::table('people')->whereNull('deleted_at')->count(),
                'locked_users' => DB::table('users')->whereNotNull('locked_at')->whereNull('deleted_at')->count(),
            ];

        $recentEvents = AuditEvent::with('actor:id,name,username', 'subject:id,name,username')
            ->latest('created_at')
            ->limit(8)
            ->get(['id', 'actor_id', 'subject_id', 'event', 'result', 'created_at']);

        return response()->json(['stats' => $stats, 'recent_events' => $recentEvents, 'activity' => app(DashboardActivity::class)->summary()]);
    }
}

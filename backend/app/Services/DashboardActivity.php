<?php

namespace App\Services;

use App\Models\AuditEvent;

class DashboardActivity
{
    public function summary(): array
    {
        $start = now()->startOfDay()->subDays(6);
        $counts = AuditEvent::query()
            ->where('created_at', '>=', $start)
            ->whereIn('event', ['auth.login.succeeded', 'auth.login.failed'])
            ->selectRaw('DATE(created_at) as day, event, COUNT(*) as total')
            ->groupByRaw('DATE(created_at), event')
            ->get();
        $days = collect(range(0, 6))->map(function ($offset) use ($start, $counts) {
            $date = $start->copy()->addDays($offset)->toDateString();
            $rows = $counts->where('day', $date);

            return [
                'date' => $date,
                'success' => (int) $rows->where('event', 'auth.login.succeeded')->sum('total'),
                'failed' => (int) $rows->where('event', 'auth.login.failed')->sum('total'),
            ];
        });

        return ['days' => $days, 'success' => $days->sum('success'), 'failed' => $days->sum('failed')];
    }
}

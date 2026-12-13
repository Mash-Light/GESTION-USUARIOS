<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Services\DashboardActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_counts_only_real_login_events_within_the_seven_day_window(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        foreach ([
            ['auth.login.succeeded', now()],
            ['auth.login.succeeded', now()->subDays(6)->startOfDay()],
            ['auth.login.failed', now()],
            ['auth.login.succeeded', now()->subDays(7)],
            ['users.created', now()],
        ] as [$event, $date]) {
            AuditEvent::create(['event' => $event, 'result' => 'success', 'created_at' => $date]);
        }
        $summary = app(DashboardActivity::class)->summary();
        $this->assertCount(7, $summary['days']);
        $this->assertSame(2, $summary['success']);
        $this->assertSame(1, $summary['failed']);
        $this->assertSame(0, $summary['days'][1]['success']);
        $this->assertSame(1, $summary['days'][0]['success']);
    }

    public function test_empty_activity_returns_zero_counts_without_fabricated_statistics(): void
    {
        $summary = app(DashboardActivity::class)->summary();
        $this->assertSame(0, $summary['success']);
        $this->assertSame(0, $summary['failed']);
        $this->assertCount(7, $summary['days']);
    }
}

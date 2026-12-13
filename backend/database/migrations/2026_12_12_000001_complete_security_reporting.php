<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_events', function (Blueprint $table): void {
            $table->index(['subject_id', 'event', 'id'], 'audit_subject_event_id');
            $table->index(['event', 'created_at'], 'audit_event_created');
        });
        Schema::table('people', fn (Blueprint $table) => $table->index(['first_surname', 'id'], 'people_surname_id'));
        Schema::table('users', fn (Blueprint $table) => $table->index(['name', 'id'], 'users_name_id'));
        DB::table('menu_items')->updateOrInsert(['path' => '/welcome'], ['label' => 'Mi cuenta', 'icon' => 'users', 'permission_id' => null, 'sort_order' => 0, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP PROCEDURE IF EXISTS sp_dashboard_summary');
            DB::unprepared(<<<'SQL'
                CREATE PROCEDURE sp_dashboard_summary(IN active_after BIGINT)
                SELECT
                    (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) AS total_users,
                    (SELECT COUNT(*) FROM people WHERE deleted_at IS NULL) AS total_people,
                    (SELECT COUNT(*) FROM users WHERE locked_at IS NOT NULL AND deleted_at IS NULL) AS locked_users,
                    (SELECT COUNT(*) FROM sessions s INNER JOIN users u ON u.id = s.user_id
                        WHERE s.last_activity >= active_after AND u.active_session_hash = SHA2(s.id, 256)
                        AND u.deleted_at IS NULL AND u.locked_at IS NULL) AS active_sessions,
                    (SELECT COUNT(*) FROM audit_events WHERE event = 'auth.login.succeeded') AS total_sessions,
                    (SELECT COUNT(*) FROM audit_events WHERE event = 'auth.login.failed') AS failed_login_attempts
                SQL);
        }
    }

    public function down(): void
    {
        Schema::table('audit_events', function (Blueprint $table): void {
            // MySQL can replace the implicit FK index with the new composite index.
            // Restore a supporting index before dropping that composite on rollback.
            $table->index('subject_id', 'audit_subject_id_rollback');
            $table->dropIndex('audit_subject_event_id');
            $table->dropIndex('audit_event_created');
        });
        Schema::table('people', fn (Blueprint $table) => $table->dropIndex('people_surname_id'));
        Schema::table('users', fn (Blueprint $table) => $table->dropIndex('users_name_id'));
        DB::table('menu_items')->where('path', '/welcome')->delete();
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP PROCEDURE IF EXISTS sp_dashboard_summary');
            DB::unprepared('CREATE PROCEDURE sp_dashboard_summary() SELECT (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) AS total_users, (SELECT COUNT(*) FROM people WHERE deleted_at IS NULL) AS total_people, (SELECT COUNT(*) FROM users WHERE locked_at IS NOT NULL AND deleted_at IS NULL) AS locked_users');
        }
    }
};

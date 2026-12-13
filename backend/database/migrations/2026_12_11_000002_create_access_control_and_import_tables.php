<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name', 40)->unique();
            $t->string('label', 80);
            $t->timestamps();
        });
        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->string('label', 120);
            $t->timestamps();
        });
        Schema::create('role_user', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['role_id', 'user_id']);
        });
        Schema::create('permission_role', function (Blueprint $t) {
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->primary(['permission_id', 'role_id']);
        });
        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->string('label', 80);
            $t->string('path', 120);
            $t->string('icon', 30);
            $t->foreignId('permission_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->char('active_session_hash', 64)->nullable()->index();
            $t->boolean('must_change_password')->default(false);
            $t->index(['locked_at', 'deleted_at']);
        });
        Schema::create('import_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->char('sha256', 64)->unique();
            $t->unsignedInteger('rows_seen')->default(0);
            $t->unsignedInteger('created_count')->default(0);
            $t->unsignedInteger('updated_count')->default(0);
            $t->unsignedInteger('skipped_count')->default(0);
            $t->json('errors')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP PROCEDURE IF EXISTS sp_dashboard_summary');
            DB::unprepared(<<<'SQL'
                CREATE PROCEDURE sp_dashboard_summary()
                SELECT
                    (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) AS total_users,
                    (SELECT COUNT(*) FROM people WHERE deleted_at IS NULL) AS total_people,
                    (SELECT COUNT(*) FROM users WHERE locked_at IS NOT NULL AND deleted_at IS NULL) AS locked_users
                SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP PROCEDURE IF EXISTS sp_dashboard_summary');
        }
        Schema::dropIfExists('import_batches');
        Schema::table('users', function (Blueprint $t) {
            $t->dropIndex(['locked_at', 'deleted_at']);
            $t->dropColumn(['active_session_hash', 'must_change_password']);
        });
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};

<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountProvisioningService;
use App\Services\AuditLogger;
use App\Support\IdentityRules;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class RequirementsComplianceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function loginAs(string $role = 'admin', array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['password' => Hash::make('ValidPassword9!')], $attributes));
        $user->roles()->sync([Role::where('name', $role)->value('id')]);
        $response = $this->withCredentials()->postJson('/api/auth/login', ['identifier' => $user->email, 'password' => 'ValidPassword9!'])->assertOk();
        $cookie = $response->getCookie(config('session.cookie'));
        $this->withCookie($cookie->getName(), $cookie->getValue());

        return $user;
    }

    public function test_an_admin_cannot_modify_unlock_or_delete_another_admin(): void
    {
        $target = User::factory()->create();
        $target->roles()->sync([Role::where('name', 'admin')->value('id')]);
        $this->loginAs();
        $this->putJson('/api/users/'.$target->id, ['role' => 'viewer'])->assertForbidden();
        $this->postJson('/api/users/'.$target->id.'/unlock')->assertForbidden();
        $this->deleteJson('/api/users/'.$target->id)->assertForbidden();
        $this->assertNotSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_operator_cannot_access_administrative_dashboard_or_import(): void
    {
        $this->loginAs('operator');
        $this->getJson('/api/dashboard')->assertForbidden();
        $this->postJson('/api/imports/people')->assertForbidden();
    }

    public function test_temporary_password_is_enforced_by_server(): void
    {
        $this->loginAs('admin', ['must_change_password' => true]);
        $this->getJson('/api/auth/me')->assertOk();
        $this->getJson('/api/people')->assertForbidden()->assertJsonPath('code', 'password_change_required');
    }

    public function test_common_user_can_edit_own_allowed_data_and_cannot_edit_someone_else(): void
    {
        $person = Person::create(['first_name' => 'Own', 'first_surname' => 'Person', 'identification' => '1234567890']);
        $other = Person::create(['first_name' => 'Other', 'first_surname' => 'Person', 'identification' => '1234567891']);
        $this->loginAs('viewer', ['person_id' => $person->id]);
        $this->putJson('/api/auth/profile', ['first_name' => 'Updated', 'first_surname' => 'Person'])->assertOk()->assertJsonPath('user.person.first_name', 'Updated');
        $this->putJson('/api/auth/profile', ['identification' => '1234567892'])->assertUnprocessable();
        $this->putJson('/api/people/'.$other->id, ['first_name' => 'Wrong', 'first_surname' => 'Person', 'identification' => '1234567891'])->assertForbidden();
        $this->assertDatabaseHas('people', ['id' => $other->id, 'first_name' => 'Other']);
    }

    public function test_identity_password_and_identification_rules_cover_boundaries(): void
    {
        foreach (['Short!', 'lowercase9!', 'NoSign123', 'Space A9!', str_repeat('A', 72).'!', str_repeat('Ñ', 36).'!'] as $password) {
            $this->assertTrue(Validator::make(['password' => $password, 'password_confirmation' => $password], ['password' => IdentityRules::password()])->fails());
        }
        $this->assertFalse(Validator::make(['password' => 'Valid12!', 'password_confirmation' => 'Valid12!'], ['password' => IdentityRules::password()])->fails());
        foreach ([str_repeat('A', 71).'!', 'Ñandú12!'] as $password) {
            $this->assertFalse(Validator::make(['password' => $password, 'password_confirmation' => $password], ['password' => IdentityRules::password()])->fails());
        }
        $this->loginAs();
        foreach (['123456789', '12345678901', '1234a67890', '1234444567'] as $identification) {
            $this->postJson('/api/people', ['first_name' => 'Test', 'first_surname' => 'Person', 'identification' => $identification])->assertUnprocessable();
        }
        $this->postJson('/api/people', ['first_name' => 'Test', 'first_surname' => 'Person', 'identification' => '1234567890'])->assertCreated();
        $this->postJson('/api/people', ['first_name' => 'Test', 'first_surname' => 'Person', 'identification' => '1234567890'])->assertUnprocessable();
    }

    public function test_email_algorithm_and_many_collisions_preserve_valid_usernames(): void
    {
        $role = Role::where('name', 'viewer')->firstOrFail();
        $service = app(AccountProvisioningService::class);
        for ($index = 0; $index < 11; $index++) {
            $person = Person::create(['first_name' => 'Juan Alberto', 'first_surname' => 'Piguave', 'second_surname' => 'Loor', 'identification' => (string) (1234567800 + $index)]);
            $created = $service->createForPerson($person, $role);
            $this->assertSame('jpiguavel'.($index === 0 ? '' : $index).'@mail.com', $created['user']->email);
            $this->assertMatchesRegularExpression('/^(?=.*[A-Z])(?=.*[0-9])[A-Za-z0-9]{8,20}$/', $created['user']->username);
        }
        foreach (['123', '中文', 'A'] as $index => $name) {
            $person = Person::create(['first_name' => $name, 'first_surname' => $name, 'identification' => (string) (2345678900 + $index)]);
            $created = $service->createForPerson($person, $role);
            $this->assertMatchesRegularExpression('/^(?=.*[A-Z])(?=.*[0-9])[A-Za-z0-9]{8,20}$/', $created['user']->username);
        }
    }

    public function test_recovery_is_generic_expires_and_does_not_unlock_disabled_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create(['locked_at' => now(), 'failed_attempts' => 3]);
        $real = $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk()->json();
        $unknown = $this->postJson('/api/auth/forgot-password', ['email' => 'unknown@example.test'])->assertOk()->json();
        $this->assertSame($real, $unknown);
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });
        $payload = ['email' => $user->email, 'token' => $token, 'password' => 'Changed9!', 'password_confirmation' => 'Changed9!'];
        $this->travel(61)->minutes();
        $this->postJson('/api/auth/reset-password', $payload)->assertUnprocessable();
        $this->travelBack();
        $this->postJson('/api/auth/reset-password', $payload)->assertOk();
        $this->assertNotNull($user->fresh()->locked_at);
        $this->assertSame(3, $user->fresh()->failed_attempts);
        $this->postJson('/api/auth/reset-password', $payload)->assertUnprocessable();
    }

    public function test_welcome_remembers_failures_and_menu_is_database_driven_for_common_user(): void
    {
        $user = User::factory()->create(['password' => Hash::make('ValidPassword9!')]);
        $user->roles()->sync([Role::where('name', 'viewer')->value('id')]);
        $this->postJson('/api/auth/login', ['identifier' => $user->email, 'password' => 'incorrect'])->assertUnprocessable();
        $response = $this->withCredentials()->postJson('/api/auth/login', ['identifier' => $user->email, 'password' => 'ValidPassword9!'])->assertOk()->assertJsonPath('user.failed_attempts', 1)->assertJsonPath('user.is_admin', false);
        $cookie = $response->getCookie(config('session.cookie'));
        $this->withCookie($cookie->getName(), $cookie->getValue());
        $menu = $this->getJson('/api/auth/me')->assertOk()->json('user.menu');
        $this->assertContains('/welcome', array_column($menu, 'path'));
        $this->assertNotContains('/', array_column($menu, 'path'));
        $this->assertNotContains('/import', array_column($menu, 'path'));
    }

    public function test_pagination_sort_picker_and_query_count_do_not_grow_per_row(): void
    {
        $this->loginAs();
        for ($i = 0; $i < 25; $i++) {
            Person::create(['first_name' => 'Item', 'first_surname' => sprintf('Surname%02d', $i), 'identification' => (string) (2345678900 + $i)]);
        }
        $this->getJson('/api/people?per_page=10&page=2&sort=first_surname&direction=desc')->assertOk()->assertJsonPath('current_page', 2)->assertJsonCount(10, 'data');
        $this->getJson('/api/people?sort=invalid')->assertUnprocessable();
        $this->getJson('/api/users?direction=invalid')->assertUnprocessable();
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->getJson('/api/people?per_page=10&without_account=1')->assertOk();
        $small = count(DB::getQueryLog());
        DB::flushQueryLog();
        $this->getJson('/api/people?per_page=100&without_account=1')->assertOk();
        $large = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThanOrEqual($small + 1, $large);
        $plan = DB::select('EXPLAIN SELECT id FROM people WHERE identification = ?', ['2345678901']);
        $this->assertSame('const', $plan[0]->type);
        $this->assertStringContainsString('identification', $plan[0]->key);
    }

    public function test_csv_reports_invalid_rows_and_recovers_incomplete_batch(): void
    {
        $this->loginAs();
        $contents = "identification,first_name,first_surname,second_surname,birth_date\n1234567890,Ana,Perez,Lopez,1995-03-10\n1234444567,Ana,Perez,,1995-03-10\n";
        DB::table('import_batches')->insert(['sha256' => hash('sha256', $contents)]);
        $file = UploadedFile::fake()->createWithContent('people.csv', $contents);
        $this->post('/api/imports/people', ['file' => $file], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.created_count', 1)->assertJsonPath('data.skipped_count', 1)->assertJsonPath('data.errors.0.row', 3)->assertJsonStructure(['data' => ['errors' => [['fields' => ['identification']]]]]);
        $this->assertDatabaseHas('import_batches', ['sha256' => hash('sha256', $contents), 'created_count' => 1]);
    }

    public function test_csv_rejects_oversized_row_count_before_any_persistence(): void
    {
        $this->loginAs();
        $contents = "identification,first_name,first_surname,second_surname,birth_date\n".str_repeat("1234567890,Ana,Perez,,1995-03-10\n", 10001);
        $file = UploadedFile::fake()->createWithContent('too-many.csv', $contents);
        $this->post('/api/imports/people', ['file' => $file], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertDatabaseCount('people', 5);
        $this->assertDatabaseCount('import_batches', 0);
    }

    public function test_failed_audit_rolls_back_person_creation(): void
    {
        $this->loginAs();
        $this->mock(AuditLogger::class, fn ($mock) => $mock->shouldReceive('record')->once()->andThrow(new \RuntimeException('Synthetic audit storage failure')));
        $this->postJson('/api/people', ['first_name' => 'Rollback', 'first_surname' => 'Person', 'identification' => '1234567890'])->assertStatus(500);
        $this->assertDatabaseMissing('people', ['identification' => '1234567890']);
    }

    public function test_expired_session_and_logout_cannot_be_reused(): void
    {
        $user = $this->loginAs('viewer');
        $this->travel(config('session.lifetime') + 1)->minutes();
        $this->app['auth']->forgetGuards();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->travelBack();
        $response = $this->postJson('/api/auth/login', ['identifier' => $user->email, 'password' => 'ValidPassword9!'])->assertOk();
        $cookie = $response->getCookie(config('session.cookie'));
        $this->withCookie($cookie->getName(), $cookie->getValue());
        $this->postJson('/api/auth/logout')->assertOk();
        $this->withCookie($cookie->getName(), $cookie->getValue());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_login_unknown_account_is_generic_and_generated_username_can_authenticate(): void
    {
        $unknown = $this->postJson('/api/auth/login', ['identifier' => 'unknown@example.test', 'password' => 'WrongPassword9!'])->assertUnprocessable()->json('errors.identifier');
        $user = User::factory()->create(['password' => Hash::make('ValidPassword9!')]);
        $known = $this->postJson('/api/auth/login', ['identifier' => $user->email, 'password' => 'WrongPassword9!'])->assertUnprocessable()->json('errors.identifier');
        $this->assertSame($unknown, $known);
        $person = Person::create(['first_name' => 'Ana', 'first_surname' => 'Paz', 'identification' => '1234567890']);
        $account = app(AccountProvisioningService::class)->createForPerson($person, Role::where('name', 'viewer')->firstOrFail());
        $this->postJson('/api/auth/login', ['identifier' => $account['user']->username, 'password' => $account['temporary_password']])->assertOk()->assertJsonPath('user.must_change_password', true);
    }

    public function test_validation_insert_uniqueness_race_returns_safe_conflict_and_rolls_back(): void
    {
        $this->loginAs();
        Person::creating(function (Person $person): void {
            if ($person->identification === '1234567890') {
                DB::table('people')->insert($person->getAttributes());
            }
        });
        try {
            $response = $this->postJson('/api/people', ['first_name' => 'Concurrent', 'first_surname' => 'Insert', 'identification' => '1234567890'])->assertConflict();
            $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
            $this->assertStringNotContainsString('insert into', strtolower($response->getContent()));
            $this->assertDatabaseMissing('people', ['identification' => '1234567890']);
        } finally {
            Person::flushEventListeners();
        }
    }
}

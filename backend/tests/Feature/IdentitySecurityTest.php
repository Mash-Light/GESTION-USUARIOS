<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Person;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountProvisioningService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class IdentitySecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $role = 'admin'): User
    {
        $user = User::factory()->create([
            'username' => 'admin-test',
            'password' => Hash::make('CorrectHorse9!'),
        ]);
        $user->roles()->sync([Role::query()->where('name', $role)->value('id')]);

        return $user;
    }

    private function login(User $user)
    {
        $this->withCredentials();
        $response = $this->postJson('/api/auth/login', [
            'identifier' => $user->email,
            'password' => 'CorrectHorse9!',
        ])->assertOk();
        $cookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->assertTrue(hash_equals((string) $user->fresh()->active_session_hash, hash('sha256', $cookie->getValue())));
        $this->assertDatabaseHas('sessions', ['id' => $cookie->getValue(), 'user_id' => $user->id]);
        $this->withCookie($cookie->getName(), $cookie->getValue());

        return $cookie;
    }

    public function test_login_accepts_username_and_locks_after_three_bad_passwords(): void
    {
        $user = $this->user();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->postJson('/api/auth/login', ['identifier' => $user->username, 'password' => 'wrong-password'])->assertUnprocessable();
        }

        $this->assertNotNull($user->fresh()->locked_at);
        $this->postJson('/api/auth/login', ['identifier' => $user->email, 'password' => 'CorrectHorse9!'])->assertUnprocessable();
        $this->assertDatabaseCount('audit_events', 4);
    }

    public function test_second_login_invalidates_the_previous_session(): void
    {
        $user = $this->user('viewer');
        $firstCookie = $this->login($user);
        $this->getJson('/api/auth/me')->assertOk();

        $secondResponse = $this->postJson('/api/auth/login', [
            'identifier' => $user->email,
            'password' => 'CorrectHorse9!',
        ])->assertOk();
        $secondCookie = $secondResponse->getCookie(config('session.cookie'));
        $this->assertNotNull($secondCookie);

        $this->withCookie($firstCookie->getName(), $firstCookie->getValue())
            ->getJson('/api/auth/me')->assertUnauthorized();

        $this->withCookie($secondCookie->getName(), $secondCookie->getValue());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/auth/me')->assertOk();
    }

    public function test_name_collisions_get_unique_account_identities(): void
    {
        $role = Role::query()->where('name', 'viewer')->first();
        $first = Person::query()->create(['first_name' => 'Ana', 'first_surname' => 'Perez', 'identification' => '1234567890']);
        $second = Person::query()->create(['first_name' => 'Ana', 'first_surname' => 'Perez', 'identification' => '1234567891']);
        $service = app(AccountProvisioningService::class);

        $one = $service->createForPerson($first, $role);
        $two = $service->createForPerson($second, $role);

        $this->assertNotSame($one['user']->username, $two['user']->username);
        $this->assertNotSame($one['user']->email, $two['user']->email);
        $this->assertTrue($one['user']->must_change_password);
        $this->assertTrue(Hash::check($one['temporary_password'], $one['user']->password));
    }

    public function test_viewer_cannot_mutate_people(): void
    {
        $user = $this->user('viewer');
        Person::query()->create(['first_name' => 'Luis', 'first_surname' => 'Soto', 'identification' => '1234567890']);
        $this->login($user);

        $this->postJson('/api/people', [
            'first_name' => 'Ana',
            'first_surname' => 'Perez',
            'identification' => '1234567891',
        ])->assertForbidden();

        $this->assertDatabaseCount('people', 6);
    }

    public function test_admin_can_create_update_and_soft_delete_people(): void
    {
        $this->login($this->user());
        $created = $this->postJson('/api/people', [
            'first_name' => 'Eva',
            'first_surname' => 'Sol',
            'identification' => '1234567890',
        ])->assertCreated()->json('data');

        $this->putJson('/api/people/'.$created['id'], [
            'first_name' => 'Eva María',
            'first_surname' => 'Sol',
            'identification' => '1234567890',
        ])->assertOk()->assertJsonPath('data.first_name', 'Eva María');

        $this->deleteJson('/api/people/'.$created['id'])->assertOk();
        $this->assertSoftDeleted('people', ['id' => $created['id']]);
        $this->assertDatabaseHas('audit_events', ['event' => 'people.created']);
        $this->assertDatabaseHas('audit_events', ['event' => 'people.updated']);
        $this->assertDatabaseHas('audit_events', ['event' => 'people.deleted']);
    }

    public function test_admin_can_unlock_change_role_and_deactivate_user(): void
    {
        $admin = $this->user();
        $target = User::factory()->create([
            'username' => 'locked-viewer',
            'locked_at' => now(),
            'failed_attempts' => 3,
        ]);
        $target->roles()->sync([Role::query()->where('name', 'viewer')->value('id')]);
        $this->login($admin);

        $this->postJson('/api/users/'.$target->id.'/unlock')->assertOk();
        $this->assertNull($target->fresh()->locked_at);
        $this->putJson('/api/users/'.$target->id, ['role' => 'operator'])->assertOk();
        $this->assertSame('operator', $target->fresh('roles')->roles->first()->name);
        $this->deleteJson('/api/users/'.$target->id)->assertOk();
        $this->assertSoftDeleted('users', ['id' => $target->id]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
    }

    public function test_csv_import_is_idempotent(): void
    {
        $user = $this->user();
        $this->login($user);
        $contents = "identification,first_name,first_surname,second_surname,birth_date\n1234567890,Ana,Perez,Lopez,1995-03-10\n";
        $firstPath = tempnam(sys_get_temp_dir(), 'csv');
        $secondPath = null;

        try {
            file_put_contents($firstPath, $contents);
            $first = $this->post('/api/imports/people', [
                'file' => new UploadedFile($firstPath, 'people.csv', 'text/csv', null, true),
            ], ['Accept' => 'application/json'])->assertCreated();
            $this->assertSame(1, $first->json('data.created_count'));

            $secondPath = tempnam(sys_get_temp_dir(), 'csv');
            file_put_contents($secondPath, $contents);
            $this->post('/api/imports/people', [
                'file' => new UploadedFile($secondPath, 'people.csv', 'text/csv', null, true),
            ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('idempotent_replay', true);
            $this->assertDatabaseCount('people', 6);
        } finally {
            if (is_file($firstPath)) {
                unlink($firstPath);
            }
            if ($secondPath && is_file($secondPath)) {
                unlink($secondPath);
            }
        }
    }

    public function test_admin_can_manage_roles_and_permissions(): void
    {
        $admin = $this->user();
        $this->login($admin);
        $permissionId = Permission::query()->where('name', 'people.view')->value('id');

        $role = $this->postJson('/api/roles', [
            'name' => 'support',
            'label' => 'Soporte',
            'permissions' => [$permissionId],
        ])->assertCreated()->json('data');

        $this->assertSame('people.view', $role['permissions'][0]['name']);
        $this->putJson('/api/roles/'.$role['id'], ['label' => 'Soporte de lectura', 'permissions' => []])
            ->assertOk()->assertJsonPath('data.permissions', []);
    }

    public function test_dashboard_executes_mysql_summary_procedure(): void
    {
        $this->login($this->user());

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.total_users', 1)
            ->assertJsonPath('stats.total_people', 5);
    }

    public function test_password_reset_token_is_single_use(): void
    {
        Notification::fake();
        $user = $this->user();
        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])
            ->assertOk()
            ->assertJsonStructure(['message']);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });
        $payload = [
            'email' => $user->email,
            'token' => $token,
            'password' => 'NewSecureHorse19!',
            'password_confirmation' => 'NewSecureHorse19!',
        ];

        $this->postJson('/api/auth/reset-password', $payload)->assertOk();
        $this->assertTrue(Hash::check($payload['password'], $user->fresh()->password));
        $this->postJson('/api/auth/reset-password', $payload)->assertUnprocessable();
    }

    public function test_account_creation_returns_one_time_password_and_forces_change(): void
    {
        $user = $this->user();
        $person = Person::query()->create(['first_name' => 'Mia', 'first_surname' => 'Luna', 'identification' => '1234567890']);
        $this->login($user);

        $response = $this->postJson('/api/users', ['person_id' => $person->id, 'role' => 'viewer'])->assertCreated();
        $temporaryPassword = $response->json('temporary_password');
        $account = User::query()->findOrFail($response->json('data.id'));

        $this->assertNotEmpty($temporaryPassword);
        $this->assertTrue($account->must_change_password);
        $this->assertTrue(Hash::check($temporaryPassword, $account->password));
    }
}

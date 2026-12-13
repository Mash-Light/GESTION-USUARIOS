<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CriticalConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_simultaneous_logins_leave_exactly_one_usable_session(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Concurrent9!')]);
        $user->roles()->sync([Role::where('name', 'viewer')->value('id')]);
        $request = ['uri' => '/api/auth/login', 'data' => ['identifier' => $user->email, 'password' => 'Concurrent9!']];
        $results = $this->race($request, $request);
        $this->assertSame([200, 200], array_column($results, 'status'));
        $activeHash = $user->fresh()->active_session_hash;
        $this->assertCount(1, array_filter($results, fn ($result) => hash_equals($activeHash, $result['session_hash'])));
        $statuses = [];
        foreach ($results as $result) {
            $statuses[] = $this->worker(['uri' => '/api/auth/me', 'method' => 'GET', 'cookies' => [$result['cookie_name'] => $result['cookie_value']]])['status'];
        }
        sort($statuses);
        $this->assertSame([200, 401], $statuses);
    }

    public function test_same_reset_token_can_only_be_consumed_once_simultaneously(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);
        $request = ['uri' => '/api/auth/reset-password', 'data' => ['email' => $user->email, 'token' => $token, 'password' => 'Concurrent9!', 'password_confirmation' => 'Concurrent9!']];
        $results = $this->race($request, $request);
        $statuses = array_column($results, 'status');
        sort($statuses);
        $this->assertSame([200, 422], $statuses);
        $this->assertTrue(Hash::check('Concurrent9!', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_same_person_cannot_receive_two_accounts_simultaneously(): void
    {
        $person = Person::create(['first_name' => 'Concurrent', 'first_surname' => 'Person', 'identification' => '1234567890']);
        $request = ['operation' => 'provision', 'person_id' => $person->id];
        $statuses = array_column($this->race($request, $request), 'status');
        sort($statuses);
        $this->assertSame([201, 409], $statuses);
        $this->assertSame(1, User::where('person_id', $person->id)->count());
    }

    private function start(array $input): array
    {
        $resource = proc_open([PHP_BINARY, base_path('tests/Support/concurrent-request.php')], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
        $this->assertIsResource($resource);
        fwrite($pipes[0], json_encode($input, JSON_THROW_ON_ERROR));
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        return ['resource' => $resource, 'pipes' => $pipes];
    }

    private function finish(array &$process): array
    {
        $deadline = microtime(true) + 30;
        do {
            $status = proc_get_status($process['resource']);
            if (! $status['running']) {
                break;
            }
            usleep(10000);
        } while (microtime(true) < $deadline);
        if ($status['running']) {
            proc_terminate($process['resource']);
        }
        $stdout = stream_get_contents($process['pipes'][1]);
        $stderr = stream_get_contents($process['pipes'][2]);
        fclose($process['pipes'][1]);
        fclose($process['pipes'][2]);
        $closed = proc_close($process['resource']);
        $process['resource'] = null;
        $this->assertFalse($status['running'], 'Concurrent worker timeout.');
        $this->assertSame(0, $status['exitcode'] >= 0 ? $status['exitcode'] : $closed, $stderr);

        return json_decode($stdout, true, 512, JSON_THROW_ON_ERROR);
    }

    private function worker(array $input): array
    {
        $process = $this->start($input);

        return $this->finish($process);
    }

    private function race(array $first, array $second): array
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'senior-http-race-'.bin2hex(random_bytes(8));
        mkdir($directory);
        $gate = $directory.DIRECTORY_SEPARATOR.'gate';
        $ready = [$directory.DIRECTORY_SEPARATOR.'one', $directory.DIRECTORY_SEPARATOR.'two'];
        $processes = [];
        try {
            $processes[] = $this->start($first + ['gate' => $gate, 'ready' => $ready[0]]);
            $processes[] = $this->start($second + ['gate' => $gate, 'ready' => $ready[1]]);
            $deadline = microtime(true) + 15;
            while ((! is_file($ready[0]) || ! is_file($ready[1])) && microtime(true) < $deadline) {
                usleep(10000);
            }
            $this->assertFileExists($ready[0]);
            $this->assertFileExists($ready[1]);
            file_put_contents($gate, 'go', LOCK_EX);
            $results = [];
            foreach ($processes as &$process) {
                $results[] = $this->finish($process);
            }

            return $results;
        } finally {
            foreach ($processes as $process) {
                if (is_resource($process['resource'])) {
                    proc_terminate($process['resource']);
                    fclose($process['pipes'][1]);
                    fclose($process['pipes'][2]);
                    proc_close($process['resource']);
                }
            }
            foreach (array_merge($ready, [$gate]) as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($directory);
        }
    }
}

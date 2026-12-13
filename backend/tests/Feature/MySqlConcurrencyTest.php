<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MySqlConcurrencyTest extends TestCase
{
    public function test_parallel_account_provisioning_preserves_unique_identities(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('This concurrency test requires MySQL.');
        }

        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('db:seed', ['--force' => true]);

        $identificationOne = (string) random_int(1_000_000_000, 9_999_999_999);
        do {
            $identificationTwo = (string) random_int(1_000_000_000, 9_999_999_999);
        } while ($identificationTwo === $identificationOne);

        $first = Person::query()->create([
            'first_name' => 'Concurrent',
            'first_surname' => 'Identity',
            'identification' => $identificationOne,
        ]);
        $second = Person::query()->create([
            'first_name' => 'Concurrent',
            'first_surname' => 'Identity',
            'identification' => $identificationTwo,
        ]);

        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'gestion-senior-race-'.bin2hex(random_bytes(8));
        if (! mkdir($directory)) {
            $this->fail('Could not create the isolated worker directory.');
        }

        $readyOne = $directory.DIRECTORY_SEPARATOR.'one.ready';
        $readyTwo = $directory.DIRECTORY_SEPARATOR.'two.ready';
        $gate = $directory.DIRECTORY_SEPARATOR.'start';
        $processes = [];
        $userIds = [];

        try {
            $processes[] = $this->startWorker($first->id, $readyOne, $gate);
            $processes[] = $this->startWorker($second->id, $readyTwo, $gate);

            $deadline = microtime(true) + 15;
            while ((! is_file($readyOne) || ! is_file($readyTwo)) && microtime(true) < $deadline) {
                usleep(20_000);
            }
            $this->assertFileExists($readyOne);
            $this->assertFileExists($readyTwo);
            file_put_contents($gate, 'go', LOCK_EX);

            foreach ($processes as $process) {
                $this->assertProcessSucceeded($process);
            }

            $accounts = User::query()->whereIn('person_id', [$first->id, $second->id])->get();
            $this->assertCount(2, $accounts);
            $this->assertCount(2, $accounts->pluck('username')->unique());
            $this->assertCount(2, $accounts->pluck('email')->unique());
            $userIds = $accounts->pluck('id')->all();
        } finally {
            foreach ($processes as $process) {
                if (is_resource($process['resource'])) {
                    if (proc_get_status($process['resource'])['running']) {
                        proc_terminate($process['resource']);
                    }
                    foreach ($process['pipes'] as $pipe) {
                        if (is_resource($pipe)) {
                            fclose($pipe);
                        }
                    }
                    proc_close($process['resource']);
                }
            }

            $userIds = DB::table('users')->whereIn('person_id', [$first->id, $second->id])->pluck('id')->all();
            if ($userIds) {
                DB::table('sessions')->whereIn('user_id', $userIds)->delete();
                DB::table('users')->whereIn('id', $userIds)->delete();
            }
            DB::table('people')->whereIn('id', [$first->id, $second->id])->delete();

            $resolved = realpath($directory);
            $tempRoot = realpath(sys_get_temp_dir()).DIRECTORY_SEPARATOR;
            if ($resolved && strncasecmp($resolved, $tempRoot, strlen($tempRoot)) === 0
                && str_starts_with(basename($resolved), 'gestion-senior-race-')) {
                foreach ([$readyOne, $readyTwo, $gate] as $path) {
                    if (is_file($path)) {
                        unlink($path);
                    }
                }
                rmdir($resolved);
            }
        }
    }

    private function startWorker(int $personId, string $readyPath, string $gatePath): array
    {
        $command = [
            PHP_BINARY,
            base_path('artisan'),
            'app:race-account-worker',
            (string) $personId,
            $readyPath,
            $gatePath,
        ];
        $pipes = [];
        $process = proc_open($command, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, base_path());

        $this->assertIsResource($process);
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        return ['resource' => $process, 'pipes' => $pipes];
    }

    private function assertProcessSucceeded(array &$process): void
    {
        $deadline = microtime(true) + 25;
        $status = proc_get_status($process['resource']);
        while ($status['running'] && microtime(true) < $deadline) {
            usleep(20_000);
            $status = proc_get_status($process['resource']);
        }

        $stdout = stream_get_contents($process['pipes'][1]);
        $stderr = stream_get_contents($process['pipes'][2]);
        fclose($process['pipes'][1]);
        fclose($process['pipes'][2]);
        $closedStatus = proc_close($process['resource']);
        $process['resource'] = null;
        $process['pipes'] = [];
        $exitCode = $status['exitcode'] >= 0 ? $status['exitcode'] : $closedStatus;

        $this->assertFalse($status['running'], 'Concurrent account worker timed out.');
        $this->assertSame(0, $exitCode, trim($stderr.' '.$stdout));
    }
}

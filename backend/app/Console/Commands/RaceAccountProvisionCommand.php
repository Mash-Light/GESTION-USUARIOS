<?php

namespace App\Console\Commands;

use App\Models\Person;
use App\Models\Role;
use App\Services\AccountProvisioningService;
use Illuminate\Console\Command;

class RaceAccountProvisionCommand extends Command
{
    protected $signature = 'app:race-account-worker {personId} {readyPath} {gatePath}';

    protected $description = 'Testing-only worker used for MySQL concurrency verification';

    public function handle(AccountProvisioningService $provisioner): int
    {
        if (! app()->environment('testing')) {
            return self::FAILURE;
        }

        $readyPath = $this->argument('readyPath');
        $gatePath = $this->argument('gatePath');
        $directory = realpath(dirname($readyPath));
        $tempRoot = realpath(sys_get_temp_dir()).DIRECTORY_SEPARATOR;

        if (! $directory || strncasecmp($directory, $tempRoot, strlen($tempRoot)) !== 0
            || realpath(dirname($gatePath)) !== $directory
            || file_exists($readyPath) || file_exists($gatePath)) {
            return self::FAILURE;
        }

        if (file_put_contents($readyPath, 'ready', LOCK_EX) === false) {
            return self::FAILURE;
        }

        $deadline = microtime(true) + 20;
        while (! is_file($gatePath) && microtime(true) < $deadline) {
            usleep(20_000);
        }

        if (! is_file($gatePath)) {
            return self::FAILURE;
        }

        $person = Person::query()->findOrFail((int) $this->argument('personId'));
        $role = Role::query()->where('name', 'viewer')->firstOrFail();
        $provisioner->createForPerson($person, $role);

        return self::SUCCESS;
    }
}

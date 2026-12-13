<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Support\IdentityRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Crea una cuenta administradora de forma interactiva';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Nombre'));
        $email = mb_strtolower(trim((string) $this->ask('Correo de acceso')));
        $password = $this->secret('Contraseña (mínimo 8 caracteres, mayúscula, signo y sin espacios)');
        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || Validator::make(['password' => $password, 'password_confirmation' => $password], ['password' => IdentityRules::password()])->fails()) {
            $this->error('Datos inválidos. Verifica nombre, correo y longitud de contraseña.');

            return self::FAILURE;
        }

        if (User::withTrashed()->where('email', $email)->exists()) {
            $this->error('El correo ya está en uso.');

            return self::FAILURE;
        }

        $base = preg_replace('/[^a-zA-Z0-9]/', '', Str::ascii(Str::before($email, '@')));
        $username = 'Admin'.substr($base, 0, 10).'001';
        if (User::withTrashed()->where('username', $username)->exists()) {
            $username = 'Admin'.Str::random(10).'001';
        }

        DB::transaction(function () use ($name, $email, $username, $password): void {
            $role = Role::query()->where('name', 'admin')->firstOrFail();
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'username' => $username,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]);
            $user->roles()->sync([$role->id]);
        });
        $this->info('Cuenta administradora creada.');

        return self::SUCCESS;
    }
}

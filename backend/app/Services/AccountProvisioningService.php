<?php

namespace App\Services;

use App\Models\Person;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AccountProvisioningService
{
    /** @return array{user: User, temporary_password: string} */
    public function createForPerson(Person $person, Role $role): array
    {
        for ($attempt = 0; $attempt < 1000; $attempt++) {
            try {
                return DB::transaction(function () use ($person, $role, $attempt): array {
                    $lockedPerson = Person::query()->lockForUpdate()->findOrFail($person->id);

                    if ($lockedPerson->user()->withTrashed()->exists()) {
                        throw new RuntimeException('The person already has an account.');
                    }

                    $firstName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', Str::ascii($lockedPerson->first_name)));
                    $surname = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', Str::ascii($lockedPerson->first_surname)));
                    $secondSurname = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', Str::ascii($lockedPerson->second_surname ?? '')));
                    $base = substr($firstName, 0, 1).$surname.substr($secondSurname, 0, 1);
                    $base = substr($base ?: 'usuario', 0, 50);
                    $suffix = (string) ($attempt + 1);
                    $usernameBase = preg_match('/^[a-z]/', $base) ? ucfirst($base) : 'Usuario'.$base;
                    $username = substr(str_pad($usernameBase, 7, 'usuario'), 0, 20 - strlen($suffix)).$suffix;
                    $email = $base.($attempt === 0 ? '' : (string) $attempt).'@'.config('mail.identity_domain', 'mail.com');

                    if (User::withTrashed()->where('username', $username)->orWhere('email', $email)->exists()) {
                        throw new RuntimeException('IDENTITY_COLLISION');
                    }

                    $temporaryPassword = Str::password(24);
                    $user = User::query()->create([
                        'person_id' => $lockedPerson->id,
                        'name' => $lockedPerson->full_name,
                        'username' => $username,
                        'email' => $email,
                        'password' => Hash::make($temporaryPassword),
                        'must_change_password' => true,
                    ]);
                    $user->roles()->sync([$role->id]);

                    return ['user' => $user, 'temporary_password' => $temporaryPassword];
                }, 3);
            } catch (QueryException $exception) {
                if (! in_array((string) ($exception->errorInfo[0] ?? ''), ['23000', '23505'], true)) {
                    throw $exception;
                }
            } catch (RuntimeException $exception) {
                if ($exception->getMessage() !== 'IDENTITY_COLLISION') {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Unable to create a unique account identity.');
    }
}

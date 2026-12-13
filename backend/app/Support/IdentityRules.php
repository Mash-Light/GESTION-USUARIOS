<?php

namespace App\Support;

use Illuminate\Validation\Rule;

class IdentityRules
{
    public static function password(): array
    {
        return [
            'required', 'string', 'min:8', 'max:72',
            'regex:/\p{Lu}/u', 'regex:/[\p{P}\p{S}]/u', 'not_regex:/\s/u', 'confirmed',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('La contraseña no puede superar 72 bytes con bcrypt.');
                }
            },
        ];
    }

    public static function person(?int $personId = null, bool $unique = true): array
    {
        $identification = ['required', 'regex:/^[0-9]{10}$/', 'not_regex:/([0-9])\1{3}/'];
        if ($unique) {
            $identification[] = Rule::unique('people', 'identification')->ignore($personId);
        }

        return [
            'first_name' => ['required', 'string', 'max:80'],
            'first_surname' => ['required', 'string', 'max:80'],
            'second_surname' => ['nullable', 'string', 'max:80'],
            'identification' => $identification,
            'birth_date' => ['nullable', 'date', 'before:today'],
        ];
    }
}

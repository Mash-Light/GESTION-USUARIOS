<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticationService
{
    public function login(Request $request, array $data): ?User
    {
        $identifier = mb_strtolower(trim($data['identifier']));
        $user = DB::transaction(function () use ($identifier, $data, $request): ?User {
            $lockedUser = User::query()->where(fn ($query) => $query->where('email', $identifier)
                ->orWhere('username', $identifier))->lockForUpdate()->first();
            // A valid dummy hash keeps password hashing on the unknown-account path.
            $passwordHash = $lockedUser?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            $validPassword = Hash::check($data['password'], $passwordHash);
            if (! $lockedUser || $lockedUser->locked_at || ! $validPassword) {
                if ($lockedUser && ! $lockedUser->locked_at) {
                    $lockedUser->failed_attempts = min(3, $lockedUser->failed_attempts + 1);
                    if ($lockedUser->failed_attempts === 3) {
                        $lockedUser->locked_at = now();
                        $lockedUser->active_session_hash = null;
                        DB::table('sessions')->where('user_id', $lockedUser->id)->delete();
                    }
                    $lockedUser->save();
                }
                app(AuditLogger::class)->record($request, null, $lockedUser, 'auth.login.failed', 'denied');

                return null;
            }
            $previousAttempts = $lockedUser->failed_attempts;
            $request->session()->regenerate();
            Auth::login($lockedUser);
            $sessionId = $request->session()->getId();
            $lockedUser->forceFill(['failed_attempts' => 0, 'active_session_hash' => hash('sha256', $sessionId)])->save();
            DB::table('sessions')->where('user_id', $lockedUser->id)->where('id', '<>', $sessionId)->delete();
            app(AuditLogger::class)->record($request, $lockedUser, $lockedUser, 'auth.login.succeeded', 'success', ['previous_failed_attempts' => $previousAttempts]);

            return $lockedUser;
        }, 3);

        return $user;
    }

    public function reset(Request $request, array $data): string
    {
        $data['email'] = mb_strtolower(trim($data['email']));
        $status = DB::transaction(function () use ($data, $request): string {
            DB::table('password_reset_tokens')->where('email', $data['email'])->lockForUpdate()->first();

            return Password::reset($data, function (User $user, string $password) use ($request): void {
                DB::transaction(function () use ($user, $password, $request): void {
                    $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
                    $lockedUser->forceFill([
                        'password' => Hash::make($password),
                        'active_session_hash' => null,
                        'must_change_password' => false,
                        'remember_token' => Str::random(60),
                    ])->save();
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                    app(AuditLogger::class)->record($request, $lockedUser, $lockedUser, 'auth.password.reset', 'success');
                });
            });
        }, 3);

        return $status;
    }

    public function changePassword(Request $request, array $data): void
    {
        DB::transaction(function () use ($request, $data): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $sessionId = $request->session()->getId();
            abort_if($user->locked_at || ! hash_equals((string) $user->active_session_hash, hash('sha256', $sessionId)), 401, 'La sesión ya no es válida.');
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'La contraseña actual no es válida.']);
            }
            $user->forceFill(['password' => Hash::make($data['password']), 'must_change_password' => false, 'active_session_hash' => hash('sha256', $sessionId)])->save();
            DB::table('sessions')->where('user_id', $user->id)->where('id', '<>', $sessionId)->delete();
            app(AuditLogger::class)->record($request, $user, $user, 'auth.password.changed', 'success');
        }, 3);

    }
}

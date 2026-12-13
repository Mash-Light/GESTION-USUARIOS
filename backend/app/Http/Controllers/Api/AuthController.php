<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AuthenticationService;
use App\Support\IdentityRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public function login(Request $request, AuthenticationService $authentication): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $user = $authentication->login($request, $data);
        if (! $user) {
            throw ValidationException::withMessages(['identifier' => 'Las credenciales no son válidas o la cuenta está bloqueada.']);
        }

        $user = $user->fresh('person', 'roles.permissions');
        Auth::setUser($user);

        return response()->json(['user' => $this->payload($user)]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->payload($request->user()->load('person', 'roles.permissions'))]);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->person_id, 409, 'La cuenta no tiene una persona asociada.');
        $rules = IdentityRules::person($user->person_id);
        $rules['identification'] = ['prohibited'];
        $rules['role'] = ['prohibited'];
        $rules['person_id'] = ['prohibited'];
        $rules['email'] = ['prohibited'];
        $data = $request->validate($rules);
        DB::transaction(function () use ($user, $data, $request): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $person = $locked->person()->lockForUpdate()->firstOrFail();
            $person->update($data);
            $locked->update(['name' => $person->full_name]);
            app(AuditLogger::class)->record($request, $locked, $locked, 'profile.updated', 'success');
        });

        return response()->json(['user' => $this->payload($user->fresh('person', 'roles.permissions'))]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $request): void {
            $hash = hash('sha256', $request->session()->getId());
            User::query()->whereKey($user->id)->where('active_session_hash', $hash)->update(['active_session_hash' => null]);
            app(AuditLogger::class)->record($request, $user, $user, 'auth.logout', 'success');
        });
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        try {
            Password::sendResetLink(['email' => mb_strtolower(trim($data['email']))]);
        } catch (Throwable) {
            // Keep the response generic and avoid logging a reset URL or token.
        }

        return response()->json(['message' => 'Si el correo está registrado, recibirás instrucciones para restablecer tu contraseña.']);
    }

    public function reset(Request $request, AuthenticationService $authentication): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => IdentityRules::password(),
        ]);
        $status = $authentication->reset($request, $data);

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => 'El enlace no es válido o venció. Solicita uno nuevo.'], 422);
        }

        return response()->json(['message' => 'Contraseña actualizada. Ya puedes iniciar sesión.']);
    }

    public function changePassword(Request $request, AuthenticationService $authentication): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => IdentityRules::password(),
        ]);
        $authentication->changePassword($request, $data);

        return response()->json(['message' => 'Contraseña actualizada.']);
    }

    private function payload(User $user): array
    {
        $user->loadMissing('person', 'roles.permissions');
        $menuQuery = DB::table('menu_items')->where('active', true)
            ->where(fn ($builder) => $builder->whereNull('permission_id')->orWhereIn('permission_id', fn ($query) => $query->select('permission_id')->from('permission_role')
                ->whereIn('role_id', fn ($subquery) => $subquery->select('role_id')->from('role_user')->where('user_id', $user->id))));
        if (! $user->isAdministrator()) {
            $menuQuery->whereNotIn('path', ['/', '/import']);
        }
        $menu = $menuQuery->orderBy('sort_order')->get(['label', 'path', 'icon']);
        $latestLogin = AuditEvent::where('subject_id', $user->id)->where('event', 'auth.login.succeeded')->latest('id')->first();

        return [
            'id' => $user->id,
            'name' => $user->person?->full_name ?? $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'person' => $user->person,
            'roles' => $user->roles->pluck('name'),
            'permissions' => $user->permissionNames(),
            'menu' => $menu,
            'must_change_password' => $user->must_change_password,
            'is_admin' => $user->isAdministrator(),
            'last_session_at' => DB::table('audit_events')->where('subject_id', $user->id)->where('event', 'auth.login.succeeded')->orderByDesc('id')->skip(1)->value('created_at'),
            'failed_attempts' => $latestLogin?->context['previous_failed_attempts'] ?? $user->failed_attempts,
        ];
    }
}

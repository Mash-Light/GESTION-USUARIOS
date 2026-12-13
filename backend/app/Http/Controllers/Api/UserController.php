<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Person;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountProvisioningService;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['person', 'roles:id,name,label']);
        if ($term = trim($request->string('q')->toString())) {
            $query->where(fn ($builder) => $builder
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('username', 'like', "%{$term}%")
                ->orWhereHas('person', fn ($person) => $person->where('identification', 'like', "%{$term}%")));
        }
        if ($request->string('status')->toString() === 'locked') {
            $query->whereNotNull('locked_at');
        } elseif ($request->string('status')->toString() === 'active') {
            $query->whereNull('locked_at');
        }
        $sort = $request->validate(['sort' => ['sometimes', 'in:name,username,email,created_at'], 'direction' => ['sometimes', 'in:asc,desc'], 'status' => ['sometimes', 'nullable', 'in:active,locked']]);

        return response()->json($query->orderBy($sort['sort'] ?? 'name', $sort['direction'] ?? 'asc')->orderBy('id')->paginate(min(100, max(10, $request->integer('per_page', 20)))));
    }

    public function roles(): JsonResponse
    {
        return response()->json(Role::with('permissions:id,name,label')->orderBy('id')->get());
    }

    public function store(Request $request, AccountProvisioningService $provisioner): JsonResponse
    {
        $data = $request->validate([
            'person_id' => ['required', 'integer', 'exists:people,id'],
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        try {
            $account = DB::transaction(function () use ($provisioner, $data, $request): array {
                $created = $provisioner->createForPerson(Person::query()->findOrFail($data['person_id']), Role::query()->where('name', $data['role'])->firstOrFail());
                app(AuditLogger::class)->record($request, $request->user(), $created['user'], 'users.created', 'success');

                return $created;
            });
        } catch (RuntimeException $exception) {
            $message = match ($exception->getMessage()) {
                'The person already has an account.' => 'La persona ya tiene una cuenta.',
                'IDENTITY_COLLISION', 'Unable to create a unique account identity.' => 'No se pudo generar una identidad única. Intenta nuevamente.',
                default => throw $exception,
            };

            return response()->json(['message' => $message], 409);
        } catch (QueryException $exception) {
            if (in_array((string) ($exception->errorInfo[0] ?? ''), ['23000', '23505'], true)) {
                return response()->json(['message' => 'The person already has an account.'], 409);
            }
            throw $exception;
        }

        $user = $account['user'];

        return response()->json([
            'data' => $user->load('person', 'roles:id,name,label'),
            'temporary_password' => $account['temporary_password'],
            'must_change_password' => true,
        ], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_if($user->isAdministrator(), 403, 'Las cuentas administradoras están protegidas.');
        abort_if($user->is($request->user()), 422, 'You cannot change your own role here.');
        $data = $request->validate([
            'role' => ['sometimes', 'required', 'string', 'exists:roles,name'],
            'active' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $user, $request): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_if($user->isAdministrator(), 403, 'Las cuentas administradoras están protegidas.');
            if (isset($data['role'])) {
                $roleId = Role::query()->where('name', $data['role'])->value('id');
                $user->roles()->sync([$roleId]);
            }
            if (array_key_exists('active', $data) && ! $data['active']) {
                $user->forceFill(['locked_at' => now(), 'active_session_hash' => null])->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            } elseif (($data['active'] ?? false) && $user->locked_at) {
                $user->forceFill(['locked_at' => null, 'failed_attempts' => 0])->save();
            }
            app(AuditLogger::class)->record($request, $request->user(), $user, 'users.updated', 'success');
        });

        return response()->json(['data' => $user->fresh('person', 'roles:id,name,label')]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->isAdministrator(), 403, 'Las cuentas administradoras están protegidas.');
        abort_if($user->is($request->user()), 422, 'You cannot deactivate your own account.');
        DB::transaction(function () use ($user, $request): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_if($user->isAdministrator(), 403, 'Las cuentas administradoras están protegidas.');
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->forceFill(['active_session_hash' => null])->save();
            $user->delete();
            app(AuditLogger::class)->record($request, $request->user(), $user, 'users.deleted', 'success');
        });

        return response()->json(['message' => 'Account deactivated.']);
    }

    public function unlock(Request $request, User $user): JsonResponse
    {
        abort_if($user->isAdministrator(), 403, 'Las cuentas administradoras están protegidas.');
        DB::transaction(function () use ($user, $request): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_if($locked->isAdministrator(), 403, 'Las cuentas administradoras están protegidas.');
            $locked->forceFill(['failed_attempts' => 0, 'locked_at' => null, 'active_session_hash' => null])->save();
            DB::table('sessions')->where('user_id', $locked->id)->delete();
            app(AuditLogger::class)->record($request, $request->user(), $locked, 'users.unlocked', 'success');
        });

        return response()->json(['message' => 'Account unlocked.']);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function permissions(): JsonResponse
    {
        return response()->json(Permission::query()->orderBy('name')->get(['id', 'name', 'label']));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'alpha_dash:ascii', 'max:40', 'unique:roles,name'],
            'label' => ['required', 'string', 'max:80'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);
        $role = DB::transaction(function () use ($data, $request): Role {
            $role = Role::query()->create(['name' => $data['name'], 'label' => $data['label']]);
            $role->permissions()->sync($data['permissions'] ?? []);
            app(AuditLogger::class)->record($request, $request->user(), null, 'roles.created', 'success', ['role_id' => $role->id]);

            return $role->load('permissions');
        });

        return response()->json(['data' => $role], 201);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        abort_if($role->name === 'admin', 422, 'El rol administrador está protegido.');
        $data = $request->validate([
            'label' => ['sometimes', 'required', 'string', 'max:80'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);
        DB::transaction(function () use ($data, $role, $request): void {
            if (isset($data['label'])) {
                $role->label = $data['label'];
                $role->save();
            }
            if (array_key_exists('permissions', $data)) {
                $role->permissions()->sync($data['permissions']);
            }
            app(AuditLogger::class)->record($request, $request->user(), null, 'roles.updated', 'success', ['role_id' => $role->id]);
        });

        return response()->json(['data' => $role->fresh('permissions')]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        abort_if($role->name === 'admin', 422, 'El rol administrador está protegido.');
        if ($role->users()->exists()) {
            return response()->json(['message' => 'El rol aún está asignado a cuentas.'], 409);
        }
        DB::transaction(function () use ($role, $request): void {
            $role->delete();
            app(AuditLogger::class)->record($request, $request->user(), null, 'roles.deleted', 'success', ['role_id' => $role->id]);
        });

        return response()->json(['message' => 'Rol eliminado.']);
    }
}

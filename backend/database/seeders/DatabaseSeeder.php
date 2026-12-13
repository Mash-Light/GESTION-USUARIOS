<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Person;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permissionLabels = [
            'dashboard.view' => 'Ver panel',
            'people.view' => 'Ver personas',
            'people.create' => 'Crear personas',
            'people.update' => 'Actualizar personas',
            'people.delete' => 'Eliminar personas',
            'users.view' => 'Ver usuarios',
            'users.create' => 'Crear usuarios',
            'users.update' => 'Actualizar usuarios y desbloquear cuentas',
            'users.delete' => 'Desactivar usuarios',
            'roles.manage' => 'Administrar roles y permisos',
            'audit.view' => 'Ver auditoría',
            'imports.create' => 'Importar personas',
        ];
        foreach ($permissionLabels as $name => $label) {
            Permission::query()->updateOrCreate(['name' => $name], ['label' => $label]);
        }

        $permissions = Permission::query()->get()->keyBy('name');
        $rolePermissions = [
            'admin' => array_keys($permissionLabels),
            'operator' => ['people.view', 'people.create', 'users.view'],
            'viewer' => ['people.view'],
        ];
        $roleLabels = ['admin' => 'Administrador', 'operator' => 'Operador', 'viewer' => 'Consulta'];
        foreach ($rolePermissions as $name => $permissionNames) {
            $role = Role::query()->updateOrCreate(['name' => $name], ['label' => $roleLabels[$name]]);
            $role->permissions()->sync(collect($permissionNames)->map(fn ($permission) => $permissions[$permission]->id)->all());
        }

        $menu = [
            ['Resumen', '/', 'grid', 'dashboard.view', 1],
            ['Personas', '/people', 'users', 'people.view', 2],
            ['Usuarios', '/users', 'shield', 'users.view', 3],
            ['Auditoría', '/audit', 'activity', 'audit.view', 4],
            ['Importar', '/import', 'upload', 'imports.create', 5],
            ['Roles', '/roles', 'shield', 'roles.manage', 6],
        ];
        foreach ($menu as [$label, $path, $icon, $permission, $order]) {
            DB::table('menu_items')->updateOrInsert(
                ['path' => $path],
                ['label' => $label, 'icon' => $icon, 'permission_id' => $permissions[$permission]->id, 'sort_order' => $order, 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        $people = [
            ['9081726351', 'Ana', 'Vega', 'Ríos', '1995-03-10'],
            ['9081726352', 'Luis', 'Soto', 'Mena', '1990-07-22'],
            ['9081726353', 'Lucía', 'Mora', 'Reyes', '1992-04-15'],
            ['9081726354', 'Mateo', 'Paz', 'Luna', '1988-11-02'],
            ['9081726355', 'Sara', 'León', 'Cedeño', '1998-01-30'],
        ];
        foreach ($people as [$identification, $firstName, $firstSurname, $secondSurname, $birthDate]) {
            Person::query()->firstOrCreate(['identification' => $identification], [
                'first_name' => $firstName,
                'first_surname' => $firstSurname,
                'second_surname' => $secondSurname,
                'birth_date' => $birthDate,
            ]);
        }
    }
}

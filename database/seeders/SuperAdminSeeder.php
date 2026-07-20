<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::create([
            'email'    => 'admin@gmail.com',
            'password' => bcrypt('Admin123@'),
            'nombre'   => 'Super',
            'apellido' => 'Admin',
            'codigo'   => 'C01',
            'estado'   => 'Activo',
        ]);

        // Crear rol SuperAdmin y asignarle todos los permisos existentes
        $role = Role::firstOrCreate(['name' => 'SuperAdmin']);
        $role->syncPermissions(Permission::all());

        $superAdmin->assignRole($role);
    }
}

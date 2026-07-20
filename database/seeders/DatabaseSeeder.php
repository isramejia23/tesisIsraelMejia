<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SeederTablaPermisos::class,     // 1. Permisos (Spatie)
            SuperAdminSeeder::class,        // 2. Usuario admin + rol con todos los permisos
            SeederCatalogoServicios::class, // 3. Catálogo de servicios (códigos del Excel)
            DatabaseUpdateSeeder::class,    // 4. Regímenes + TipoObligacion base
        ]);
    }
}

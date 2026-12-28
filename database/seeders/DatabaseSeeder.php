<?php

namespace Database\Seeders;

use App\Models\Producto;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Se puede ejecutar varias veces: no duplica ni reemplaza lo que ya existe. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->administrador();
        $this->catalogo();
    }

    private function administrador(): void
    {
        if (User::where('is_admin', true)->exists()) {
            $this->command?->info('Ya existe un administrador: no se creó otro.');

            return;
        }

        $email = env('ADMIN_EMAIL', 'admin@visionperfecta.test');
        $clave = env('ADMIN_PASSWORD') ?: Str::password(14, symbols: false);

        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $user->name ?: env('ADMIN_NAME', 'Administrador'),
            'password' => $clave,
            'is_admin' => true,
        ])->save();

        $this->command?->warn("Administrador: {$email}");
        $this->command?->warn("Contraseña:    {$clave}   (guárdala: no se vuelve a mostrar)");
    }

    private function catalogo(): void
    {
        if (Producto::exists() || DB::table('categorias')->exists() || DB::table('proveedors')->exists()) {
            $this->command?->info('La base ya tiene datos: no se cargó el catálogo de ejemplo.');

            return;
        }

        $sql = file_get_contents(database_path('seed_data/seed_lentes_reales.sql'));
        // NOW() y FOREIGN_KEY_CHECKS solo existen en MySQL.
        $sql = preg_replace('/^SET .*$/m', '', $sql);
        $sql = str_replace('NOW()', "'".now()->toDateTimeString()."'", $sql);

        // El archivo asigna las compras al usuario 1; se usa el administrador real.
        $admin = User::where('is_admin', true)->value('id');
        $sql = preg_replace("/^\((\d+), 1, ('[\d-]+', [\d.]+, 'completada')/m", "(\$1, {$admin}, \$2", $sql);
        DB::unprepared($sql);
        $this->command?->info('Catálogo de ejemplo cargado: '.Producto::count().' productos.');
    }
}

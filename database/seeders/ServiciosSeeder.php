<?php

namespace Database\Seeders;

use App\Models\Servicio;
use Illuminate\Database\Seeder;

class ServiciosSeeder extends Seeder
{
    public function run(): void
    {
        // Solo carga si la tabla está vacía, para no duplicar
        if (Servicio::count() > 0) {
            $this->command->info('Ya hay servicios, no se cargan de nuevo.');
            return;
        }

        $ruta = database_path('seeders/data/servicios.json');
        if (! file_exists($ruta)) {
            $this->command->warn('No existe servicios.json');
            return;
        }

        $servicios = json_decode(file_get_contents($ruta), true);
        foreach ($servicios as $fila) {
            Servicio::forceCreate($fila);
        }

        $this->command->info(count($servicios) . ' servicios cargados.');
    }
}
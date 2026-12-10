<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        // code, nombre, slug, latitud y longitud de la capital (para el clima)
        $rows = [
            ['SCZ', 'Santa Cruz', 'santa-cruz', -17.7833, -63.1821],
            ['CBBA', 'Cochabamba', 'cochabamba', -17.3935, -66.1570],
            ['LPZ', 'La Paz', 'la-paz', -16.5000, -68.1500],
            ['TJA', 'Tarija', 'tarija', -21.5355, -64.7296],
            ['BEN', 'Beni', 'beni', -14.8333, -64.9000],
            ['PND', 'Pando', 'pando', -11.0267, -68.7692],
            ['ORU', 'Oruro', 'oruro', -17.9647, -67.1060],
            ['PTS', 'Potosí', 'potosi', -19.5836, -65.7531],
            ['CHQ', 'Chuquisaca', 'chuquisaca', -19.0196, -65.2619],
        ];

        foreach ($rows as [$code, $name, $slug, $lat, $lng]) {
            Department::updateOrCreate(['code' => $code], [
                'name' => $name, 'slug' => $slug, 'latitude' => $lat, 'longitude' => $lng,
            ]);
        }
    }
}

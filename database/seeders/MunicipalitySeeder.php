<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Municipality;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MunicipalitySeeder extends Seeder
{
    /** Lee database/seeders/data/municipalities.csv (codigo_departamento,municipio). Debe completarse con la lista oficial. */
    public function run(): void
    {
        $file = database_path('seeders/data/municipalities.csv');

        if (! is_file($file)) {
            return;
        }

        $handle = fopen($file, 'r');
        fgetcsv($handle); // cabecera

        while (($row = fgetcsv($handle)) !== false) {
            [$code, $name] = array_pad($row, 2, null);
            $department = Department::where('code', trim((string) $code))->first();

            if ($department && $name) {
                Municipality::updateOrCreate(
                    ['department_id' => $department->id, 'slug' => Str::slug($name)],
                    ['name' => trim($name)]
                );
            }
        }

        fclose($handle);
    }
}

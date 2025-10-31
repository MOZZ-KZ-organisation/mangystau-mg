<?php

namespace Database\Seeders;

use App\Models\SportType;
use App\Models\Subdivision;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(VoyagerDatabaseSeeder::class);
        $subdivisions = [
            ['name' => 'Цех №1- ПППН, 81 подразделение'],
            ['name' => 'Цех №2- ПППН, 84 подразделение'],
            ['name' => 'Цех №3- ПППН, 82 подразделение'],
            ['name' => 'Цех №4- ПППН, 89 подразделение'],
        ];
        foreach ($subdivisions as $subdivision) {
            Subdivision::create($subdivision);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\CouncilPlan;
use App\Models\SportType;
use App\Models\Subdivision;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // $subdivisions = [
        //     ['name' => 'Цех №1- ПППН, 81 подразделение'],
        //     ['name' => 'Цех №2- ПППН, 84 подразделение'],
        //     ['name' => 'Цех №3- ПППН, 82 подразделение'],
        //     ['name' => 'Цех №4- ПППН, 89 подразделение'],
        // ];
        // foreach ($subdivisions as $subdivision) {
        //     Subdivision::create($subdivision);
        // }
        CouncilPlan::insert([
            [
                'title' => 'Организация встречи с молодежью',
                'description' => 'Провести круглый стол по вопросам развития общественных инициатив',
                'date' => Carbon::parse('2025-11-20'),
                'phone' => '+7 701 555 33 44',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Подготовка предложений по благоустройству',
                'description' => 'Сбор идей от жителей, формирование отчёта, передача в акимат',
                'date' => Carbon::parse('2025-11-25'),
                'phone' => '+7 777 444 55 66',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}

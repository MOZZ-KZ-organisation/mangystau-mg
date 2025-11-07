<?php

namespace Database\Seeders;

use App\Models\CanteenItem;
use App\Models\CanteenMeal;
use App\Models\CouncilPlan;
use App\Models\MedicalService;
use App\Models\ServiceItem;
use App\Models\SportType;
use App\Models\Subdivision;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveyQuestionOption;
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
        // CouncilPlan::insert([
        //     [
        //         'title' => 'Организация встречи с молодежью',
        //         'description' => 'Провести круглый стол по вопросам развития общественных инициатив',
        //         'date' => Carbon::parse('2025-11-20'),
        //         'phone' => '+7 701 555 33 44',
        //         'created_at' => now(),
        //         'updated_at' => now(),
        //     ],
        //     [
        //         'title' => 'Подготовка предложений по благоустройству',
        //         'description' => 'Сбор идей от жителей, формирование отчёта, передача в акимат',
        //         'date' => Carbon::parse('2025-11-25'),
        //         'phone' => '+7 777 444 55 66',
        //         'created_at' => now(),
        //         'updated_at' => now(),
        //     ],
        // ]);
        // $dates = [
        //     now()->toDateString(),
        //     now()->addDay()->toDateString(),
        // ];
        // $template = [
        //     'breakfast' => [
        //         ['title' => 'Овсянка', 'weight' => '250г'],
        //         ['title' => 'Яйцо отварное', 'weight' => '60г'],
        //         ['title' => 'Чай черный', 'weight' => '200мл'],
        //     ],
        //     'lunch' => [
        //         ['title' => 'Суп чечевичный', 'weight' => '300г'],
        //         ['title' => 'Плов', 'weight' => '350г'],
        //         ['title' => 'Компот', 'weight' => '200мл'],
        //     ],
        //     'dinner' => [
        //         ['title' => 'Куриная котлета', 'weight' => '150г'],
        //         ['title' => 'Картофельное пюре', 'weight' => '200г'],
        //         ['title' => 'Кефир', 'weight' => '200мл'],
        //     ],
        // ];
        // foreach ($dates as $date) {
        //     foreach ($template as $type => $items) {
        //         $meal = CanteenMeal::create([
        //             'date' => $date,
        //             'type' => $type,
        //         ]);
        //         foreach ($items as $item) {
        //             CanteenItem::create([
        //                 'canteen_meal_id' => $meal->id,
        //                 'title' => $item['title'],
        //                 'weight' => $item['weight'],
        //             ]);
        //         }
        //     }
        // }
        // $service = MedicalService::create([
        //     'title' => 'Профилактика. Забота. Здоровье',
        //     'description' => 'Компания предоставляет работникам возможность регулярного медосмотра и консультаций.',
        //     'location' => "Медицинский центр 'Здоровье +', ул. Абая, 31",
        //     'schedule' => 'Пн-Пт 09:00 - 18:00',
        //     'phone' => '+7 7292 55 55 55',
        //     'whatsapp' => 'https://wa.me/77292555555'
        // ]);
        // ServiceItem::create([
        //     'medical_service_id' => $service->id,
        //     'title' => 'Общий медосмотр',
        //     'description' => 'Анализы, ЭКГ, давление...',
        //     'available' => true,
        // ]);
        // ServiceItem::create([
        //     'medical_service_id' => $service->id,
        //     'title' => 'Консультация невролога',
        //     'description' => 'Анализы, ЭКГ, давление...',
        //     'available' => false,
        // ]);
        $survey = Survey::create([
            'title' => 'Опрос о здоровье сотрудников',
            'description' => 'Пожалуйста ответьте на несколько вопросов о Вашем здоровье и привычках',
        ]);
        $q1 = SurveyQuestion::create([
            'survey_id' => $survey->id,
            'text' => 'Как вы оцениваете своё текущее состояние здоровья?',
            'type' => 'single',
        ]);
        SurveyQuestionOption::insert([
            ['survey_question_id'=>$q1->id,'text'=>'Отличное'],
            ['survey_question_id'=>$q1->id,'text'=>'Удовлетворительное'],
            ['survey_question_id'=>$q1->id,'text'=>'Плохое'],
        ]);
        $q2 = SurveyQuestion::create([
            'survey_id' => $survey->id,
            'text' => 'Какие виды активности вы делаете регулярно?',
            'type' => 'multiple',
        ]);
        SurveyQuestionOption::insert([
            ['survey_question_id'=>$q2->id,'text'=>'Хожу пешком'],
            ['survey_question_id'=>$q2->id,'text'=>'Плавание'],
            ['survey_question_id'=>$q2->id,'text'=>'Ничего'],
        ]);
        SurveyQuestion::create([
            'survey_id' => $survey->id,
            'text' => 'Сколько часов в неделю вы занимаетесь физической активностью?',
            'type' => 'rating',
        ]);
    }
}

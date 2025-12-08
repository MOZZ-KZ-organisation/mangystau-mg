<?php

namespace Database\Seeders;

use App\Models\CanteenItem;
use App\Models\CanteenMeal;
use App\Models\CouncilPlan;
use App\Models\MedicalService;
use App\Models\Post;
use App\Models\ServiceItem;
use App\Models\SportType;
use App\Models\Subdivision;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveyQuestionOption;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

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
        // $survey = Survey::create([
        //     'title' => 'Опрос о здоровье сотрудников'
        // ]);
        // $q1 = SurveyQuestion::create([
        //     'survey_id' => $survey->id,
        //     'text' => 'Как вы оцениваете своё текущее состояние здоровья?'
        // ]);
        // SurveyQuestionOption::insert([
        //     ['survey_question_id'=>$q1->id,'text'=>'Отличное'],
        //     ['survey_question_id'=>$q1->id,'text'=>'Удовлетворительное'],
        //     ['survey_question_id'=>$q1->id,'text'=>'Плохое'],
        // ]);
        // $q2 = SurveyQuestion::create([
        //     'survey_id' => $survey->id,
        //     'text' => 'Какие виды активности вы делаете регулярно?',
        // ]);
        // SurveyQuestionOption::insert([
        //     ['survey_question_id'=>$q2->id,'text'=>'Хожу пешком'],
        //     ['survey_question_id'=>$q2->id,'text'=>'Плавание'],
        //     ['survey_question_id'=>$q2->id,'text'=>'Ничего'],
        // ]);
        $posts = [
            [
                'title' => 'ТОО "NKB Group Спецтехника" (НКБ Груп Спецтехника”)',
                'slug' => Str::slug('nkb-group-spetstehnika') . '-' . uniqid(),
                'body' => <<<TEXT
Генеральному Директору АО «Мангистаумунайгаз» Вэня Цзыцзюню  
Первому заместителю генерального директора АО «Мангистаумунайгаз» Сейтмаганбетову Б.С.

УВЕДОМЛЕНИЕ  
20.12.2024 года между АО «Мангистаумунайгаз» и ТОО «МУРАТ ЭЛЕКТРО СТРОЙ» заключен договор на оказание услуг по аренде специальной техники с водителем на месторождении ПУ «Каламкасмунайгаз» № 1048878/2024 / на срок 2025–2027 года на сумму 395 млн тенге.

В соответствии с Порядком осуществления закупок АО «ФНБ “Самрук–Казына”» ТОО “МУРАТ ЭЛЕКТРО СТРОЙ” (далее – Покупатель) и ТОО “NKB Group Спецтехника” (далее – Продавец) заключили следующие договора купли-продажи техники:

1) № SP–84–24 от 30.12.2024 г.  
2) № SP–23–25 от 31.03.2025 г.

…

TEXT,
                'author' => 'Ескендир Мурат Дүйсенұлы',
                'language' => 'kz',
                'published_at' => '2025-08-27 10:00:00',
            ],
            [
                'title' => 'Қайырлы күн! Қазіргі таңда «ММГ» АК-да технолог маманы бойынша қызметтік...',
                'slug' => Str::slug('kaiyrly-kun-mmg') . '-' . uniqid(),
                'body' => <<<TEXT
Қайырлы күн! Қазіргі таңда «ММГ» АҚ-да технолог маманы бойынша қызметтік атқарудамын...
TEXT,
                'author' => 'Ескендир Мурат Дүйсенұлы',
                'language' => 'kz',
                'published_at' => '2025-07-17 09:00:00',
            ],
            [
                'title' => 'Ассалаумағалейкум Мен Ескендир Мұрат...',
                'slug' => Str::slug('assalaumagaleikum-men-eskendir') . '-' . uniqid(),
                'body' => <<<TEXT
Ассалаумағалейкум Мен Ескендир Мұрат түпқараған ауданы мешітінің кіші имамы атқарып жүрмін...
TEXT,
                'author' => 'Ескендир Мұрат Дүйсенұлы',
                'language' => 'kz',
                'published_at' => '2025-06-17 12:00:00',
            ],
            [
                'title' => 'Қайырлы күн! 2025 жылдың 25-26 маусымында «Мангистаумунайгаз» АҚ...',
                'slug' => Str::slug('kaiyrly-kun-2025-zhyl') . '-' . uniqid(),
                'body' => <<<TEXT
Қайырлы күн! 2025 жылдың 25-26 маусымында «Мангистаумунайгаз» АҚ...
TEXT,
                'author' => 'Гулнар',
                'language' => 'kz',
                'published_at' => '2025-05-30 08:00:00',
            ],
            [
                'title' => 'Добрый день! Спасибо за коммерческое предложение...',
                'slug' => Str::slug('dobry-den-kom-predlozhenie') . '-' . uniqid(),
                'body' => <<<TEXT
Добрый день! Спасибо за коммерческое предложение. Хотели уточнить детали...
TEXT,
                'author' => null,
                'language' => 'ru',
                'published_at' => '2025-05-10 08:00:00',
            ],
        ];
        foreach ($posts as $post) {
            Post::create($post);
        }
    }
}

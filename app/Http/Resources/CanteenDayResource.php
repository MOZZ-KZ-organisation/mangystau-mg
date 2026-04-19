<?php

namespace App\Http\Resources;

use App\Models\CanteenMeal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CanteenDayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $types = [
            'ru' => [
                'breakfast' => 'Завтрак',
                'lunch'     => 'Обед',
                'dinner'    => 'Ужин',
            ],
            'kz' => [
                'breakfast' => 'Таңғы ас',
                'lunch'     => 'Түскі ас',
                'dinner'    => 'Кешкі ас',
            ],
        ];

        $lang = $request->get('lang', 'ru');

        return [
            'meals' => $this->map(function ($meal) use ($types, $lang) {

                $type = $types[$lang][$meal->type] 
                    ?? $types['ru'][$meal->type] 
                    ?? $meal->type;

                return [
                    'type' => $type,
                    'items' => $meal->items->map(fn($i) => [
                        'title' => $i->title,
                        'weight' => $i->weight,
                    ]),
                ];
            }),
        ];
    }
}
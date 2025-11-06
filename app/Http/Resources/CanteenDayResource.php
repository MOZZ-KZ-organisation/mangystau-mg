<?php

namespace App\Http\Resources;

use App\Models\CanteenMeal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CanteenDayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $typeMap = [
            'breakfast' => 'Завтрак',
            'lunch'     => 'Обед',
            'dinner'    => 'Ужин',
        ];

        $date = $this->first()->date->format('d.m.Y');

        return [
            'date' => $date,
            'meals' => $this->map(function($meal) use ($typeMap) {
                return [
                    'type' => $typeMap[$meal->type] ?? $meal->type,
                    'items' => $meal->items->map(fn($i) => [
                        'title' => $i->title,
                        'weight' => $i->weight,
                    ]),
                ];
            }),
        ];
    }
}
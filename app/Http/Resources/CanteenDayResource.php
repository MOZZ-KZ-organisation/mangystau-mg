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
        return [
            'date' => $this->date->format('d.m.Y'),
            'meals' => CanteenMeal::where('date', $this->date)
                ->orderBy('type')
                ->get()
                ->map(function($meal) use ($typeMap) {
                    return [
                        'type' => $typeMap[$meal->type] ?? $meal->type,
                        'items' => $meal->items->map(function($i) {
                            return [
                                'title' => $i->title,
                                'weight' => $i->weight,
                            ];
                        }),
                    ];
                }),
        ];
    }
}
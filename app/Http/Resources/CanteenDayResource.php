<?php

namespace App\Http\Resources;

use App\Models\CanteenMeal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CanteenDayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'date' => $this->date->format('d.m.Y'),
            'meals' => CanteenMeal::where('date',$this->date)
                ->orderBy('type')
                ->get()
                ->map(fn($meal)=>[
                    'type'=>$meal->type,
                    'items'=>$meal->items->map(fn($i)=>[
                        'title'=>$i->title,
                        'weight'=>$i->weight,
                    ])
                ])
        ];
    }
}

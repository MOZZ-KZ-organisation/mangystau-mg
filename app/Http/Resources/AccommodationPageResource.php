<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccommodationPageResource extends JsonResource
{
    public function toArray($request)
    {
        $lang = $request->header('Accept-Language') === 'kz' ? 'kz' : 'ru';
        return [
            'id' => $this->id,
            'title' => $this->{'title_' . $lang},
            'content' => $this->{'content_' . $lang},
            'phones' => $this->phones->pluck('phone')->toArray(),
        ];
    }
}
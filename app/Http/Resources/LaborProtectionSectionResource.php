<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LaborProtectionSectionResource extends JsonResource
{
    public function toArray($request): array
    {
        $lang = $request->header('Accept-Language') === 'kz' ? 'kz' : 'ru';
        return [
            'id' => $this->id,
            'title' => $this->{'title_'.$lang},
            'description' => $this->{'description_'.$lang},
        ];
    }
}

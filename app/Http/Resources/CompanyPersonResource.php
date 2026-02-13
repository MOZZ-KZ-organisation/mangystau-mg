<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyPersonResource extends JsonResource
{
    public function toArray($request): array
    {
        $lang = $request->header('Accept-Language') === 'kz' ? 'kz' : 'ru';
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'position' => $this->{'position_'.$lang},
            'photo' => $this->photo
                ? url(asset('storage/'.$this->photo)) : null,
        ];
    }
}

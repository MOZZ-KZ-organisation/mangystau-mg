<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SurveyResource extends JsonResource {
    public function toArray($request){
        return [
            'id'=>$this->id,
            'title'=>$this->title,
            'description'=>$this->description,
            'questions'=>$this->questions->map(fn($q)=>[
                'id'=>$q->id,
                'text'=>$q->text,
                'type'=>$q->type,
                'options'=>$q->options->map(fn($o)=>[
                    'id'=>$o->id,'text'=>$o->text
                ])
            ]),
        ];
    }
}
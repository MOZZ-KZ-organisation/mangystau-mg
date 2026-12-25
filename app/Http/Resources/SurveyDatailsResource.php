<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SurveyDatailsResource extends JsonResource {
    public function toArray($request){
        return [
            'id'=>$this->id,
            'title'=>$this->title,
            'is_answered'=>(bool) $this->my_answers_exists,
            'questions'=>$this->questions->map(fn($q)=>[
                'id'=>$q->id,
                'text'=>$q->text,
                'options'=>$q->options->map(fn($o)=>[
                    'id'=>$o->id,'text'=>$o->text
                ])
            ]),
        ];
    }
}
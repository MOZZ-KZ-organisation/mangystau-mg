<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Вопрос не редактируют, а удаляют и добавляют новый: так ответ всегда относится к тому тексту, который видел сотрудник */
class CourseQuestion extends Model
{
    protected $guarded = [];
    protected $casts = ['options' => 'array', 'correct' => 'integer'];
}

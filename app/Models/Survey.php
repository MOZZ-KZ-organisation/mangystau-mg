<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Survey extends Model
{
    use HasFactory;
    protected $fillable = ['title', 'questions', 'images'];

    protected $casts = [
        'questions' => 'array',
        'images' => 'array',
    ];

    public function results()
    {
        return $this->hasMany(SurveyResult::class);
    }
}

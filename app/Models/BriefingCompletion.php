<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BriefingCompletion extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['completed_at' => 'datetime'];
}

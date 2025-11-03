<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NewsRead extends Model
{
    protected $fillable = ['news_post_id','user_id'];

    public function post(){
        return $this->belongsTo(NewsPost::class);
    }

    public function user(){
        return $this->belongsTo(User::class);
    }
}

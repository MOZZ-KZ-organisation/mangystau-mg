<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NewsPost extends Model
{
    protected $fillable = ['title','body'];

    public function reads() {
        return $this->hasMany(NewsRead::class);
    }
}

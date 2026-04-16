<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentSection extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'slug',
        'description',
    ];

    public function items()
    {
        return $this->hasMany(DocumentItem::class);
    }
}

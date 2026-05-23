<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccommodationPhone extends Model
{
    protected $fillable = [
        'accommodation_page_id',
        'phone',
        'sort_order',
    ];

    public function page()
    {
        return $this->belongsTo(AccommodationPage::class, 'accommodation_page_id');
    }
}
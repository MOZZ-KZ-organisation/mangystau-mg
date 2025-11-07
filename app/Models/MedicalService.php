<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicalService extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'description',
        'location',
        'schedule',
        'phone',
        'whatsapp',
    ];
    public function servicesList() 
    { 
        return $this->hasMany(ServiceItem::class); 
    }
}

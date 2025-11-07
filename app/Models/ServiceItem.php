<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceItem extends Model
{
    use HasFactory;
    protected $fillable = [ 'medical_service_id', 'title', 'description', 'available' ]; 
    public function medicalService() 
    { 
        return $this->belongsTo(MedicalService::class); 
    }

    protected static function booted()
    {
        static::creating(function ($item) {    
            $existingService = MedicalService::first();
            $item->medical_service_id = $existingService->id;
        });
    }
}

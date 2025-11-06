<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobVacancy extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'salary',
        'employment_type',
        'schedule',
        'work_hours',
        'payment_frequency',
        'experience',
        'medical_book_required',
        'description',
        'phone',
        'views_count',
    ];

    protected $casts = [
        'medical_book_required' => 'boolean',
    ];

    public function incrementViews()
    {
        $this->increment('views_count');
    }

    public function getEmploymentTypeRuAttribute()
    {
        return [
            'full_time' => 'Полная занятость',
            'part_time' => 'Частичная занятость',
            'contract' => 'Контракт',
            'internship' => 'Стажировка',
        ][$this->employment_type] ?? $this->employment_type;
    }
}

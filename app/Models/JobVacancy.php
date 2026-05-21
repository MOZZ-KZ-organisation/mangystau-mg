<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobVacancy extends Model
{
    use HasFactory;

    protected $fillable = [
        'title_ru',
        'title_kz',
        'description_ru',
        'description_kz',
        'schedule',
        'payment_frequency',
        'experience',
        'employment_type',
        'salary',
        'work_hours',
        'medical_book_required',
        'phone',
        'views_count',
    ];

    protected $casts = [
        'medical_book_required' => 'boolean',
    ];

    protected $appends = [
        'schedule_label',
        'payment_frequency_label',
        'experience_label'
    ];

    private function lang()
    {
        return request()->get('lang', 'ru');
    }

    private function translate($field, $value)
    {
        $lang = $this->lang();
        $map = [
            'employment_type' => [
                'ru' => [
                    'full_time' => 'Полная занятость',
                    'part_time' => 'Частичная занятость',
                    'contract' => 'Контракт',
                    'internship' => 'Стажировка',
                ],
                'kz' => [
                    'full_time' => 'Толық жұмыс',
                    'part_time' => 'Жартылай жұмыс',
                    'contract' => 'Келісімшарт',
                    'internship' => 'Тәжірибе',
                ],
            ],
            'schedule' => [
                'ru' => [
                    'full_day' => 'Полный день',
                    'shift' => 'Сменный',
                    'flexible' => 'Гибкий график',
                ],
                'kz' => [
                    'full_day' => 'Толық күн',
                    'shift' => 'Ауысымдық',
                    'flexible' => 'Икемді кесте',
                ],
            ],
            'payment_frequency' => [
                'ru' => [
                    'daily' => 'Ежедневно',
                    'weekly' => 'Еженедельно',
                    'monthly' => 'Ежемесячно',
                ],
                'kz' => [
                    'daily' => 'Күн сайын',
                    'weekly' => 'Апта сайын',
                    'monthly' => 'Ай сайын',
                ],
            ],
            'experience' => [
                'ru' => [
                    'no_experience' => 'Без опыта',
                    '1_year' => '1 год',
                    '2_years' => '2 года',
                    '3_years' => '3 года',
                    '4_years' => '4 года', 
                    '5_years' => '5 лет', 
                ],
                'kz' => [
                    'no_experience' => 'Тәжірибесіз',
                    '1_year' => '1 жыл',
                    '2_years' => '2 жыл',  
                    '3_years' => '3 жыл',
                    '4_years' => '4 жыл', 
                    '5_years' => '5 жыл', 
                ],
            ],
        ];

        return $map[$field][$lang][$value]
            ?? $map[$field]['ru'][$value]
            ?? $value;
    }

    public function getTitleAttribute()
    {
        $lang = $this->lang();
        return $this->{'title_' . $lang} ?: $this->title_ru;
    }

    public function getDescriptionAttribute()
    {
        $lang = $this->lang();
        return $this->{'description_' . $lang} ?: $this->description_ru;
    }

    public function getEmploymentTypeRuAttribute()
    {
        return $this->translate('employment_type', $this->employment_type);
    }

    public function getScheduleAttribute($value)
    {
        return $this->translate('schedule', $value);
    }

    public function getPaymentFrequencyAttribute($value)
    {
        return $this->translate('payment_frequency', $value);
    }

    public function getExperienceAttribute($value)
    {
        return $this->translate('experience', $value);
    }

    public function getScheduleLabelAttribute()
    {
        return $this->schedule;
    }

    public function getPaymentFrequencyLabelAttribute()
    {
        return $this->payment_frequency;
    }

    public function getExperienceLabelAttribute()
    {
        return $this->experience;
    }

    public function incrementViews()
    {
        $this->increment('views_count');
    }
}
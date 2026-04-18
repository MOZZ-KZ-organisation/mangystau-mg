<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_section_id',
        'title_ru',
        'title_kz',
        'file_ru',
        'file_kz',
    ];

    public function getTitleAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'title_' . $lang} ?: $this->title_ru;
    }

    public function getFileAttribute()
    {
        $lang = request()->get('lang', 'ru');
        return $this->{'file_' . $lang} ?: $this->file_ru;
    }

    public function section()
    {
        return $this->belongsTo(DocumentSection::class);
    }
}
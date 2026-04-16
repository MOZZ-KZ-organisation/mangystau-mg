<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentItem extends Model
{
    use HasFactory;
    protected $fillable = [
        'document_section_id',
        'title',
        'file',
    ];

    public function section()
    {
        return $this->belongsTo(DocumentSection::class, 'document_section_id');
    }
}

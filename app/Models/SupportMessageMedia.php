<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportMessageMedia extends Model
{
    use HasFactory;
    protected $fillable = [
        'support_message_id',
        'type',
        'path',
        'mime',
    ];

    public function message()
    {
        return $this->belongsTo(SupportMessage::class);
    }
}

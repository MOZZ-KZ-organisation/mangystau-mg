<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportThread extends Model
{
    protected $fillable = ['user_id'];

    public function messages() {
        return $this->hasMany(SupportMessage::class,'thread_id');
    }

    public function lastMessage()
    {
        return $this->hasOne(SupportMessage::class,'thread_id')->latestOfMany();
    }

    public function getLastMessageBodyAttribute()
    {
        $msg = $this->lastMessage;
        return ($msg?->user?->name ?? 'Неизвестный') . ': ' . ($msg?->body ?? '');
    }

    public function getLastMessageDateAttribute()
    {
        return $this->lastMessage?->created_at?->format('H:i d.m.Y');
    }

    public function user(){
        return $this->belongsTo(User::class);
    }
}

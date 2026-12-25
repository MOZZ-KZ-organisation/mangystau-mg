<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SosSignal extends Model
{
    protected $guarded = [];

    protected $casts = ['pressed_at' => 'datetime', 'accepted_at' => 'datetime', 'closed_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function status(): string
    {
        return $this->closed_at ? 'closed' : ($this->accepted_at ? 'accepted' : 'new');
    }
}

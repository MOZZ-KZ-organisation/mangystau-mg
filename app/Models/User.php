<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends \TCG\Voyager\Models\User
{
    use HasFactory, HasApiTokens, Notifiable;
    protected $fillable = [
        'name',
        'employee_number',
        'email',
        'phone',
        'password',
        'role_id',
        'subdivision_id',
        'birth_date'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function subdivision()
    {
        return $this->belongsTo(Subdivision::class, 'subdivision_id');
    }
}

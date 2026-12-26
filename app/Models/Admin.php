<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Override;

class Admin extends Authenticatable
{

    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'admins';

    protected $fillable = [
        'name','email',
        'email_verified_at',
        'session_id', 'password', 'plain_password', 'is_active'
    ];

    protected $casts = [
        'password',
        'remembertoken'
    ];

    protected $hidden = [
        'password',
        'plain_password',
        'remember_token',
    ];

    #[Override]
    protected function casts()
    {
        return[
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'plain_password' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }
}

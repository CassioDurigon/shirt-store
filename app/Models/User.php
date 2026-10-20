<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'google_id', 'avatar', 'active', 'last_login_at'];

    protected $attributes = ['active' => true];

    protected $hidden = ['remember_token', 'supplier_recipient'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'last_login_at' => 'datetime', 'supplier_recipient' => 'encrypted:array'];
    }
}

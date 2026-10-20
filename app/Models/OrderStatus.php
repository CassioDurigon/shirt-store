<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatus extends Model
{
    protected $fillable = ['name', 'active', 'is_initial', 'is_closed'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'is_initial' => 'boolean', 'is_closed' => 'boolean'];
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductType extends Model
{
    protected $fillable = ['name', 'active', 'default_price'];

    protected function casts(): array
    {
        return ['default_price' => 'decimal:2'];
    }
}

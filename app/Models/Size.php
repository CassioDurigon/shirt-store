<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

class Size extends Model
{
    protected $fillable = ['name', 'active', 'surcharge_enabled', 'surcharge'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'surcharge_enabled' => 'boolean', 'surcharge' => 'decimal:2'];
    }

    public function surchargeCents(): int
    {
        return $this->surcharge_enabled ? Money::cents($this->surcharge ?? '0.00') : 0;
    }
}

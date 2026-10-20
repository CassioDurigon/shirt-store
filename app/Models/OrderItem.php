<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'product_variant_id', 'name', 'model', 'size', 'quantity', 'custom_name', 'custom_number', 'unit_price', 'extra_price', 'line_total', 'image_url', 'supplier_url'];

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'extra_price' => 'decimal:2', 'line_total' => 'decimal:2'];
    }
}

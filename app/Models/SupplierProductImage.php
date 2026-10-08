<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierProductImage extends Model
{
    protected $fillable = ['supplier_product_id', 'url', 'position'];
}

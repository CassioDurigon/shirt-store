<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['number', 'token_hash', 'checkout_key', 'order_status_id', 'recipient', 'state', 'city', 'street', 'number_address', 'complement', 'phone', 'cep', 'cpf', 'email', 'total'];

    protected $hidden = ['cpf', 'token_hash', 'checkout_key'];

    protected function casts(): array
    {
        return ['order_status_id' => 'integer', 'total' => 'decimal:2', 'cpf' => 'encrypted'];
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function status()
    {
        return $this->belongsTo(OrderStatus::class, 'order_status_id');
    }

    public function history()
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }
}

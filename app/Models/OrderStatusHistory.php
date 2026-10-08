<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusHistory extends Model
{
    protected $fillable = ['order_id', 'previous_status_id', 'order_status_id', 'status_name', 'user_id', 'note'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

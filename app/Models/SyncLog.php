<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncLog extends Model
{
    protected $fillable = ['status', 'found', 'skipped', 'added', 'updated', 'unchanged', 'missing', 'errors', 'messages', 'finished_at'];

    protected function casts(): array
    {
        return ['messages' => 'array', 'finished_at' => 'datetime'];
    }
}

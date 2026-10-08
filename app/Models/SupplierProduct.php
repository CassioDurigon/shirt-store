<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierProduct extends Model
{
    protected $fillable = ['external_id', 'title', 'url', 'cover_url', 'content_hash', 'suggestions', 'source_available', 'last_seen_at'];

    protected function casts(): array
    {
        return ['suggestions' => 'array', 'last_seen_at' => 'datetime'];
    }

    public function images()
    {
        return $this->hasMany(SupplierProductImage::class)->orderBy('position');
    }
}

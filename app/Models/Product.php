<?php

namespace App\Models;

use App\Support\Money;
use App\Support\ProductMedia;
use App\Support\SupplierImageUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = ['supplier_product_id', 'category_id', 'club_id', 'product_type_id', 'name', 'slug', 'description', 'season', 'audience', 'price', 'previous_price', 'published', 'active', 'featured', 'stock_quantity'];

    protected function casts(): array
    {
        return ['stock_quantity' => 'integer', 'price' => 'decimal:2', 'previous_price' => 'decimal:2', 'published' => 'boolean', 'active' => 'boolean', 'featured' => 'boolean'];
    }

    public function supplier()
    {
        return $this->belongsTo(SupplierProduct::class, 'supplier_product_id');
    }

    public function type()
    {
        return $this->belongsTo(ProductType::class, 'product_type_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function club()
    {
        return $this->belongsTo(Club::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class)->with('size');
    }

    public function scopeVisible($query)
    {
        return $query->where('published', true)->where('active', true)->whereHas('type', fn ($q) => $q->where('active', true));
    }

    public function cents(): int
    {
        return Money::cents($this->price ?? $this->type?->default_price ?? '0.00');
    }

    public function imageUrls(): array
    {
        $images = $this->images->isNotEmpty() ? $this->images->pluck('url')->all() : ($this->supplier?->images->pluck('url')->all() ?: array_filter([$this->supplier?->cover_url]));

        return SupplierImageUrl::originals($images);
    }

    public function gallery(): array
    {
        return array_map(SupplierImageUrl::display(...), $this->imageUrls());
    }

    public function cover(): string
    {
        foreach ($this->gallery() as $url) {
            if (! ProductMedia::isVideo($url)) {
                return $url;
            }
        }

        return asset('images/placeholder.svg');
    }
}

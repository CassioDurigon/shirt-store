<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Club;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Http\Request;

class StoreController
{
    public function home()
    {
        return view('store.home', ['importantInfo' => Setting::valueOf('delivery_info'), 'featured' => Product::visible()->with(['images', 'supplier.images', 'type'])->where('featured', true)->latest()->limit(4)->get(), 'types' => ProductType::where('active', true)->orderBy('name')->get()]);
    }

    public function catalog(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100', 'club_id' => 'nullable|integer', 'category_id' => 'nullable|integer', 'product_type_id' => 'nullable|integer', 'season' => 'nullable|string|max:30', 'min' => 'nullable|numeric|min:0|max:999999.99', 'max' => 'nullable|numeric|min:0|max:999999.99', 'sort' => 'nullable|in:latest,price_asc,price_desc,name', 'page' => 'nullable|integer|min:1']);
        $types = ProductType::where('active', true)->orderBy('name')->get();
        $selectedType = $types->firstWhere('id', $r->input('product_type_id'))?->id;
        if ($r->filled('product_type_id') && ! $selectedType) {
            return redirect()->route('catalog', $r->except('product_type_id', 'page'));
        }
        $q = Product::visible()->with(['images', 'supplier.images', 'type']);
        if ($r->filled('q')) {
            $q->where('name', 'like', '%'.mb_substr($r->string('q'), 0, 100).'%');
        }
        foreach (['club_id', 'category_id', 'product_type_id', 'season'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->input($f));
            }
        }
        $price = 'COALESCE(products.price, (SELECT default_price FROM product_types WHERE product_types.id = products.product_type_id))';
        foreach (['min' => '>=', 'max' => '<='] as $k => $op) {
            if (preg_match('/^\d{1,6}(\.\d{1,2})?$/D', (string) $r->input($k, ''))) {
                $q->whereRaw("$price $op CAST(? AS DECIMAL(10, 2))", [$r->input($k)]);
            }
        }
        $q->orderByDesc('featured');
        match ($r->input('sort')) {
            'price_asc' => $q->orderByRaw("$price ASC"),'price_desc' => $q->orderByRaw("$price DESC"),'latest' => $q->latest(),default => $q->orderBy('name')
        };
        $q->orderBy('id');

        return view('store.catalog', ['products' => $q->paginate(12)->withQueryString(), 'categories' => Category::where('active', true)->get(), 'clubs' => Club::where('active', true)->get(), 'types' => $types, 'selectedType' => $selectedType, 'seasons' => Product::visible()->whereNotNull('season')->distinct()->pluck('season')]);
    }

    public function product(string $slug)
    {
        return view('store.product', ['product' => Product::visible()->with(['images', 'supplier.images', 'type', 'category', 'club', 'variants.size'])->where('slug', $slug)->firstOrFail(), 'extra' => Money::cents(Setting::valueOf('personalization_price', '0.00'))]);
    }

    public function sitemap()
    {
        return response()->view('store.sitemap', ['products' => Product::visible()->select('slug', 'updated_at')->get()])->header('Content-Type', 'application/xml');
    }
}

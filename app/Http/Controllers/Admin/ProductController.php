<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Club;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Size;
use App\Support\Money;
use App\Support\SupplierImageUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController
{
    public function index(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100', 'published' => 'nullable|in:0,1', 'product_type_id' => 'nullable|integer|exists:product_types,id', 'page' => 'nullable|integer|min:1']);
        $q = Product::with(['type', 'supplier.images', 'images'])->orderBy('name')->orderBy('id');
        if ($r->filled('q')) {
            $q->where('name', 'like', '%'.mb_substr($r->string('q'), 0, 100).'%');
        }
        if (in_array($r->input('published'), ['0', '1'], true)) {
            $q->where('published', $r->input('published'));
        }
        if ($r->filled('product_type_id')) {
            $q->where('product_type_id', $r->integer('product_type_id'));
        }

        return view('admin.products', ['products' => $q->paginate(20)->withQueryString(), 'types' => ProductType::ordered()->get()]);
    }

    public function create()
    {
        return $this->form(new Product(['active' => true]));
    }

    public function edit(Product $product)
    {
        return $this->form($product->load(['supplier.images', 'variants', 'images']));
    }

    private function form(Product $product)
    {
        return view('admin.product', compact('product') + ['categories' => Category::all(), 'clubs' => Club::all(), 'types' => ProductType::ordered()->get(), 'sizes' => Size::where('active', true)->get()]);
    }

    public function store(ProductRequest $r)
    {
        $p = new Product;
        $this->save($r, $p);

        return redirect()->route('admin.products.edit', $p)->with('success', 'Produto criado.');
    }

    public function update(ProductRequest $r, Product $product)
    {
        $this->save($r, $product);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Produto atualizado.');
    }

    private function save(ProductRequest $r, Product $p): void
    {
        $d = $r->validated();
        $sizes = $d['sizes'];
        $urls = array_values(array_filter(array_map('trim', preg_split('/\R/', $d['image_urls'] ?? ''))));
        unset($d['sizes'],$d['image_urls']);
        $urls = SupplierImageUrl::originals($urls);
        foreach ($urls as $u) {
            if (strlen($u) > 2048 || ! filter_var($u, FILTER_VALIDATE_URL) || parse_url($u, PHP_URL_SCHEME) !== 'https' || parse_url($u, PHP_URL_USER) !== null) {
                throw ValidationException::withMessages(['image_urls' => 'Use URLs HTTPS válidas, uma por linha.']);
            }
        }
        foreach (['published', 'active', 'featured'] as $f) {
            $d[$f] = $r->boolean($f);
        }
        $type = ProductType::findOrFail($d['product_type_id']);
        if ($d['published'] && (! $type->active || Money::cents($d['price'] ?? $type->default_price ?? '0.00') <= 0)) {
            throw ValidationException::withMessages(['price' => 'Defina um preço positivo e um tipo ativo para publicar.']);
        }
        DB::transaction(function () use ($p, $d, $sizes, $urls) {
            $p->fill($d)->save();
            $p->variants()->update(['active' => false]);
            foreach ($sizes as $size) {
                $p->variants()->updateOrCreate(['size_id' => $size], ['active' => true]);
            }
            $p->images()->delete();
            foreach ($urls as $i => $url) {
                $p->images()->create(['url' => $url, 'position' => $i]);
            }
        });
    }
}

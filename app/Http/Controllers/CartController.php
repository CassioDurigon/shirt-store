<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartRequest;
use App\Models\ProductVariant;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController
{
    public function index(Cart $cart)
    {
        try {
            $lines = $cart->lines();
            $problem = null;
        } catch (ValidationException $e) {
            $lines = [];
            $problem = $e->getMessage();
        }

        return view('store.cart', compact('lines', 'problem'));
    }

    public function add(CartRequest $r, Cart $cart)
    {
        $d = $r->validated();
        $v = ProductVariant::with(['product.type', 'size'])->findOrFail($d['variant_id']);
        abort_unless($v->product_id == (int) $d['product_id'] && $v->active && $v->size?->active && $v->product?->active && $v->product->published && $v->product->type?->active && $v->product->cents() > 0, 422);
        $cart->add($d + ['custom_name' => null, 'custom_number' => null]);

        return redirect()->route('cart')->with('success', 'Item adicionado ao carrinho.');
    }

    public function update(Request $r, string $key)
    {
        $d = $r->validate(['quantity' => 'required|integer|min:1|max:99']);
        $cart = session('cart', []);
        abort_unless(isset($cart[$key]), 404);
        $cart[$key]['quantity'] = (int) $d['quantity'];
        session(['cart' => $cart]);

        return back();
    }

    public function remove(string $key)
    {
        $cart = session('cart', []);
        unset($cart[$key]);
        session(['cart' => $cart]);

        return back();
    }
}

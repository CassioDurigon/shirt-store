<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Size;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Checkout
{
    public function create(array $data, Cart $cart): array
    {
        return DB::transaction(function () use ($data, $cart) {
            $key = hash('sha256', $data['checkout_nonce']);
            if (Order::where('checkout_key', $key)->exists()) {
                throw ValidationException::withMessages(['checkout' => 'Este pedido já foi enviado. Utilize o link de acompanhamento exibido anteriormente.']);
            }
            $raw = session('cart', []);
            if (! $raw) {
                throw ValidationException::withMessages(['cart' => 'Seu carrinho está vazio.']);
            }
            Product::whereIn('id', array_column($raw, 'product_id'))->orderBy('id')->lockForUpdate()->get();
            ProductVariant::whereIn('id', array_column($raw, 'variant_id'))->orderBy('id')->lockForUpdate()->get();
            ProductType::orderBy('id')->lockForUpdate()->get();
            Size::orderBy('id')->lockForUpdate()->get();
            Setting::where('key', 'personalization_price')->lockForUpdate()->first();
            $lines = $cart->lines();
            if (! hash_equals(session('checkout_quote', ''), $cart->quote($lines))) {
                throw ValidationException::withMessages(['cart' => 'O preço ou conteúdo do carrinho mudou. Revise o checkout antes de confirmar.']);
            }
            $status = OrderStatus::where('active', true)->where('is_initial', true)->firstOrFail();
            $token = bin2hex(random_bytes(32));
            $data = ['recipient' => $data['recipient'], 'phone' => $data['phone']];
            $order = Order::create($data + ['number' => 'ON-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(5))), 'token_hash' => hash('sha256', $token), 'checkout_key' => $key, 'order_status_id' => $status->id, 'total' => Money::decimal(array_sum(array_column($lines, 'total_cents')))]);
            foreach ($lines as $r) {
                $order->items()->create(['supplier_url' => $r['product']->supplier?->url, 'product_id' => $r['product_id'], 'product_variant_id' => $r['variant_id'], 'name' => $r['product']->name, 'model' => $r['product']->supplier?->title ?? $r['product']->name, 'size' => $r['variant']->size->name, 'quantity' => $r['quantity'], 'custom_name' => $r['custom_name'], 'custom_number' => $r['custom_number'], 'unit_price' => Money::decimal($r['unit_cents']), 'extra_price' => Money::decimal($r['extra_cents']), 'line_total' => Money::decimal($r['total_cents']), 'image_url' => $r['product']->cover()]);
            }
            $order->history()->create(['order_status_id' => $status->id, 'status_name' => $status->name]);

            return [$order, $token];
        });
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\Cart;
use App\Services\Checkout;
use Illuminate\Validation\ValidationException;

class CheckoutController
{
    public function index(Cart $cart)
    {
        try {
            $lines = $cart->lines();
        } catch (ValidationException $e) {
            return redirect()->route('cart')->withErrors($e->errors());
        }
        if (! $lines) {
            return redirect()->route('cart');
        }session(['checkout_nonce' => session('checkout_nonce', bin2hex(random_bytes(32))), 'checkout_quote' => $cart->quote($lines)]);

        return view('store.checkout', compact('lines'));
    }

    public function store(CheckoutRequest $r, Cart $cart, Checkout $checkout)
    {
        [$order,$token] = $checkout->create($r->validated(), $cart);
        session()->forget(['cart', 'checkout_nonce', 'checkout_quote']);

        return redirect()->route('tracking', $token)->with('success', 'Pedido recebido com sucesso. Entraremos em contato pelo WhatsApp informado para confirmar os itens e combinar a entrega, o prazo e a forma de pagamento.');
    }

    public function tracking(string $token)
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/D', $token), 404);
        $order = Order::with(['items', 'status', 'history'])->where('token_hash', hash('sha256', $token))->firstOrFail();

        return view('store.tracking', compact('order'));
    }
}

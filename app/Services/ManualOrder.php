<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManualOrder
{
    public function create(array $data, User $actor): Order
    {
        return DB::transaction(function () use ($data, $actor) {
            // Serialize submissions by this administrator, including retries from other tabs.
            User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $key = hash('sha256', 'manual:'.$actor->id.':'.$data['submission_key']);
            if ($existing = Order::where('checkout_key', $key)->first()) {
                return $existing;
            }
            $status = OrderStatus::where('active', true)->lockForUpdate()->find($data['status']);
            if (! $status) {
                throw ValidationException::withMessages(['status' => 'Selecione uma etapa ativa.']);
            }
            $items = [];
            $total = 0;
            foreach ($data['items'] as $item) {
                $cents = Money::cents($item['unit_price']);
                $lineTotal = $cents * (int) $item['quantity'];
                $total += $lineTotal;
                $items[] = [
                    'name' => $item['name'], 'size' => $item['size'], 'quantity' => $item['quantity'],
                    'supplier_url' => $item['supplier_url'],
                    'custom_name' => $item['custom_name'] ?? null, 'custom_number' => $item['custom_number'] ?? null,
                    'unit_price' => Money::decimal($cents), 'extra_price' => '0.00',
                    'line_total' => Money::decimal($lineTotal), 'image_url' => asset('images/placeholder.svg'),
                ];
            }
            $order = Order::create([
                'number' => 'MAN-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(5))),
                'token_hash' => hash('sha256', random_bytes(32)), 'checkout_key' => $key,
                'recipient' => $data['recipient'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null,
                'order_status_id' => $status->id, 'total' => Money::decimal($total),
            ]);
            $order->items()->createMany($items);
            $order->history()->create([
                'order_status_id' => $status->id, 'status_name' => $status->name, 'user_id' => $actor->id,
                'note' => 'Pedido cadastrado manualmente (venda direta).'.(filled($data['note'] ?? null) ? "\n".$data['note'] : ''),
            ]);

            return $order;
        });
    }
}

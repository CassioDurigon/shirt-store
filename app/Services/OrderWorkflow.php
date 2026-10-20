<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflow
{
    public function updateMany(array $ids, int $statusId, ?string $note, User $actor, array $expected): void
    {
        DB::transaction(function () use ($ids, $statusId, $note, $actor, $expected) {
            $orders = Order::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($orders->count() !== count($ids)) {
                throw ValidationException::withMessages(['orders' => 'A seleção mudou. Recarregue a lista de pedidos.']);
            }
            foreach ($orders as $order) {
                $this->update($order, $statusId, $note, $actor, (int) $expected[$order->id]);
            }
        });
    }

    public function update(Order $order, int $statusId, ?string $note, User $actor, int $expected): void
    {
        DB::transaction(function () use ($order, $statusId, $note, $actor, $expected) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if ($locked->order_status_id !== $expected) {
                throw ValidationException::withMessages(['status' => 'O pedido foi atualizado por outro administrador. Recarregue a página.']);
            }
            $status = OrderStatus::where('active', true)->findOrFail($statusId);
            $locked->history()->create(['previous_status_id' => $locked->order_status_id, 'order_status_id' => $status->id, 'status_name' => $status->name, 'user_id' => $actor->id, 'note' => $note]);
            $locked->update(['order_status_id' => $status->id]);
        });
    }
}

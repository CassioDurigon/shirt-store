<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\OrderSelectionRequest;
use App\Http\Requests\SupplierMessageRequest;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierMessageController
{
    public function create(OrderSelectionRequest $request)
    {
        $orders = Order::with('items.product.supplier')->whereIn('id', $request->validated('orders'))->orderBy('id')->get();

        return view('admin.supplier-message', [
            'orders' => $orders, 'fields' => SupplierMessageRequest::RECIPIENT_FIELDS,
            'recipient' => $request->user()->supplier_recipient ?? [],
        ]);
    }

    public function store(SupplierMessageRequest $request)
    {
        $data = $request->validated();
        $message = DB::transaction(function () use ($data, $request) {
            $orders = Order::whereIn('id', $data['orders'])->orderBy('id')->lockForUpdate()->get();
            if ($orders->count() !== count($data['orders'])) {
                throw ValidationException::withMessages(['orders' => 'A seleção mudou. Selecione os pedidos novamente.']);
            }
            $blocks = [];
            foreach ($orders as $order) {
                $items = $order->items()->orderBy('id')->lockForUpdate()->get();
                if ($items->isEmpty()) {
                    throw ValidationException::withMessages(['orders' => 'O pedido '.$order->number.' não possui itens.']);
                }
                foreach ($items as $item) {
                    $link = $data['links'][$item->id] ?? null;
                    if (! $link) {
                        throw ValidationException::withMessages(['links.'.$item->id => 'Informe o link do Yupoo de '.$item->name.'.']);
                    }
                    $item->update(['supplier_url' => $link]);
                    $lines = [$link, 'Tamanho: '.$item->size, 'Quantidade: '.$item->quantity];
                    if (filled($item->custom_name)) {
                        $lines[] = 'Nome: '.$item->custom_name;
                    }
                    if (filled($item->custom_number)) {
                        $lines[] = 'Número: '.$item->custom_number;
                    }
                    $blocks[] = implode("\n", $lines);
                }
            }
            $recipient = array_intersect_key($data['recipient'], SupplierMessageRequest::RECIPIENT_FIELDS);
            if ($request->boolean('save_recipient')) {
                $request->user()->supplier_recipient = $recipient;
                $request->user()->save();
            }
            $lines = [];
            foreach (SupplierMessageRequest::RECIPIENT_FIELDS as $field => $label) {
                $lines[] = $label.': '.$recipient[$field];
            }
            $blocks[] = implode("\n", $lines);

            return implode("\n\n", $blocks);
        });

        return view('admin.supplier-message-result', ['message' => $message]);
    }
}

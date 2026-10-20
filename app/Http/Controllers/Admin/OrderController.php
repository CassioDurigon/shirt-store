<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\ManualOrderRequest;
use App\Http\Requests\OrderSelectionRequest;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Services\ManualOrder;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderController
{
    public function create()
    {
        return view('admin.order-create', ['statuses' => OrderStatus::where('active', true)->get()]);
    }

    public function store(ManualOrderRequest $request, ManualOrder $manualOrder)
    {
        $order = $manualOrder->create($request->validated(), $request->user());

        return redirect()->route('admin.orders.show', $order)->with('success', 'Pedido manual cadastrado com sucesso.');
    }

    public function index(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|integer', 'page' => 'nullable|integer|min:1', 'scope' => ['nullable', Rule::in(['open', 'closed', 'all'])]]);
        $q = Order::with('status')->latest();
        $scope = $r->input('scope') ?: 'open';
        if ($scope !== 'all') {
            $q->whereHas('status', fn ($query) => $query->where('is_closed', $scope === 'closed'));
        }
        if ($r->filled('q')) {
            $s = '%'.mb_substr($r->string('q'), 0, 100).'%';
            $q->where(fn ($q) => $q->where('number', 'like', $s)->orWhere('recipient', 'like', $s)->orWhere('email', 'like', $s));
        }
        if ($r->filled('status')) {
            $q->where('order_status_id', $r->input('status'));
        }

        return view('admin.orders', ['orders' => $q->paginate(20)->withQueryString(), 'statuses' => OrderStatus::all(), 'scope' => $scope]);
    }

    public function bulk(OrderSelectionRequest $request, OrderWorkflow $workflow)
    {
        $data = $request->validate(['action' => ['required', Rule::in(['status', 'supplier'])]]);
        $ids = $request->validated('orders');
        if ($data['action'] === 'supplier') {
            return redirect()->route('admin.orders.supplier', ['orders' => $ids]);
        }
        $rules = ['status' => ['required', 'integer', Rule::exists('order_statuses', 'id')->where('active', true)], 'note' => 'nullable|string|max:2000'];
        foreach ($ids as $id) {
            $rules['expected.'.$id] = 'required|integer';
        }
        $data = $request->validate($rules);
        $workflow->updateMany($ids, (int) $data['status'], $data['note'] ?? null, $request->user(), $data['expected']);

        return back()->with('success', count($ids).' pedido(s) atualizado(s).');
    }

    public function show(Order $order)
    {
        return view('admin.order', ['order' => $order->load(['items', 'status', 'history.user']), 'statuses' => OrderStatus::where('active', true)->get()]);
    }

    public function update(Request $r, Order $order, OrderWorkflow $workflow)
    {
        Gate::authorize('update', $order);
        $d = $r->validate(['status' => 'required|integer|exists:order_statuses,id', 'expected' => 'required|integer', 'note' => 'nullable|string|max:2000']);
        $workflow->update($order, (int) $d['status'], $d['note'] ?? null, $r->user(), (int) $d['expected']);

        return back()->with('success', 'Histórico atualizado.');
    }
}

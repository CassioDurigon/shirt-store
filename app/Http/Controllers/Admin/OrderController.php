<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\OrderStatus;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController
{
    public function index(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|integer', 'page' => 'nullable|integer|min:1']);
        $q = Order::with('status')->latest();
        if ($r->filled('q')) {
            $s = '%'.mb_substr($r->string('q'), 0, 100).'%';
            $q->where(fn ($q) => $q->where('number', 'like', $s)->orWhere('recipient', 'like', $s)->orWhere('email', 'like', $s));
        }
        if ($r->filled('status')) {
            $q->where('order_status_id', $r->input('status'));
        }

        return view('admin.orders', ['orders' => $q->paginate(20)->withQueryString(), 'statuses' => OrderStatus::all()]);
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

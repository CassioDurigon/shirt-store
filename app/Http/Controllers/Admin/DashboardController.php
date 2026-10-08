<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\SyncLog;

class DashboardController
{
    public function __invoke()
    {
        return view('admin.dashboard', ['orders' => Order::with('status')->latest()->limit(8)->get(), 'statuses' => OrderStatus::withCount('orders')->get(), 'published' => Product::where('published', true)->count(), 'pending' => Product::where('published', false)->count(), 'sync' => SyncLog::latest()->first(), 'syncErrors' => SyncLog::where('errors', '>', 0)->latest()->limit(3)->get()]);
    }
}

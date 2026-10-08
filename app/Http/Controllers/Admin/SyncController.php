<?php

namespace App\Http\Controllers\Admin;

use App\Models\SyncLog;
use App\Services\SyncCatalog;

class SyncController
{
    public function index()
    {
        return view('admin.sync', ['logs' => SyncLog::latest()->paginate(10)]);
    }

    public function store(SyncCatalog $sync)
    {
        config(['shop.sync_seconds' => 20, 'shop.sync_albums' => 5]);
        try {
            $log = $sync->run();

            return back()->with('success', 'Sincronização encerrada: '.$log->status.'. Consulte o histórico.');
        } catch (\RuntimeException $e) {
            return back()->withErrors(['sync' => 'Já existe uma sincronização ou a fonte está indisponível.']);
        }
    }
}

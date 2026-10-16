<?php

namespace App\Http\Controllers\Admin;

use App\Catalog\YupooCatalogProvider;
use App\Jobs\ImportCatalog;
use App\Models\Setting;
use App\Models\SyncLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncController
{
    public function index()
    {
        $parameters = ['yupoo_url' => Setting::valueOf('yupoo_url', config('shop.yupoo_url'))];
        foreach (['sync_pages', 'sync_albums', 'sync_delay_ms'] as $key) {
            $parameters[$key] = Setting::valueOf($key, (string) config('shop.'.$key));
        }

        return view('admin.sync', ['logs' => SyncLog::latest()->paginate(10), 'parameters' => $parameters]);
    }

    public function store(Request $request)
    {
        $parameters = $request->validate([
            'yupoo_url' => ['required', 'string', 'max:2048'],
            'sync_pages' => ['required', 'integer', 'between:1,100'],
            'sync_albums' => ['required', 'integer', 'between:1,10000'],
            'sync_delay_ms' => ['required', 'integer', 'between:0,5000'],
        ]);
        if (! YupooCatalogProvider::validUrl($parameters['yupoo_url'])) {
            throw ValidationException::withMessages(['yupoo_url' => 'Use https://usuario.x.yupoo.com/albums?tab=gallery']);
        }

        DB::transaction(function () use ($parameters) {
            foreach ($parameters as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
            }
            $log = SyncLog::create(['status' => 'queued']);
            ImportCatalog::dispatch($log->id, $parameters)->onConnection('database')->onQueue('imports');
        });

        return redirect()->route('admin.sync')->with('success', 'Importação agendada. Você pode sair desta página e acompanhar o resultado no histórico.');
    }
}

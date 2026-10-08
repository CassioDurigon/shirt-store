<?php

namespace App\Http\Controllers\Admin;

use App\Catalog\YupooCatalogProvider;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettingsController
{
    public function index()
    {
        return view('admin.settings', ['settings' => Setting::all()->pluck('value', 'key')]);
    }

    public function update(Request $r)
    {
        $d = $r->validate(['store_name' => 'required|string|max:80', 'store_phone' => 'nullable|string|max:30', 'store_whatsapp' => 'nullable|regex:/^\d{10,13}$/D', 'store_email' => 'nullable|email|max:190', 'personalization_price' => ['required', 'regex:/^\d{1,6}(\.\d{1,2})?$/D'], 'yupoo_url' => 'required|string|max:2048', 'supplier_costs' => 'required|string|max:10000', 'tax_estimates' => 'required|string|max:10000', 'delivery_info' => 'required|string|max:2000']);
        if (! YupooCatalogProvider::validUrl($d['yupoo_url'])) {
            throw ValidationException::withMessages(['yupoo_url' => 'Use https://usuario.x.yupoo.com/albums?tab=gallery']);
        }
        DB::transaction(function () use ($d) {
            foreach ($d as $k => $v) {
                Setting::updateOrCreate(['key' => $k], ['value' => $v]);
            }
        });

        return back()->with('success', 'Configurações salvas.');
    }
}

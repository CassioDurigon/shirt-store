<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingsController
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');
        if (in_array($settings['favicon_emoji'] ?? '', ['🖤', '🤍', '💙', '❤️'])) {
            $settings['favicon_emoji'] = '💚';
        }

        return view('admin.settings', compact('settings'));
    }

    public function update(Request $r)
    {
        $d = $r->validate(['primary_color' => ['sometimes', 'required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'], 'favicon_emoji' => ['sometimes', 'required', 'string', Rule::in(array_keys(config('favicon.options')))], 'store_name' => 'required|string|max:80', 'store_phone' => 'nullable|string|max:30', 'store_whatsapp' => 'nullable|regex:/^\d{10,13}$/D', 'store_email' => 'nullable|email|max:190', 'personalization_price' => ['required', 'regex:/^\d{1,6}(\.\d{1,2})?$/D'], 'delivery_info' => 'required|string|max:2000']);
        DB::transaction(function () use ($d) {
            foreach ($d as $k => $v) {
                Setting::updateOrCreate(['key' => $k], ['value' => $v]);
            }
        });

        return back()->with('success', 'Configurações salvas.');
    }
}

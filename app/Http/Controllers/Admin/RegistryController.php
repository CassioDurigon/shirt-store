<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Club;
use App\Models\OrderStatus;
use App\Models\ProductType;
use App\Models\Size;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistryController
{
    private const MODELS = ['categorias' => Category::class, 'clubes' => Club::class, 'tipos' => ProductType::class, 'tamanhos' => Size::class, 'status' => OrderStatus::class];

    private function model(string $kind): string
    {
        abort_unless(isset(self::MODELS[$kind]), 404);

        return self::MODELS[$kind];
    }

    public function index(string $kind)
    {
        $m = $this->model($kind);

        return view('admin.registry', ['kind' => $kind, 'records' => $kind === 'tipos' ? ProductType::ordered()->get() : $m::orderBy('id')->get()]);
    }

    public function save(Request $r, string $kind, ?int $id = null)
    {
        $m = $this->model($kind);
        $record = $id ? $m::findOrFail($id) : new $m;
        $d = $r->validate(['name' => ['required', 'string', 'max:100', Rule::unique($record->getTable(), 'name')->ignore($id)], 'default_price' => ['nullable', 'regex:/^\d{1,6}(\.\d{1,2})?$/D'], 'active' => 'boolean', 'is_initial' => 'boolean', 'is_closed' => 'boolean']);
        $d['active'] = $r->boolean('active');
        if ($kind === 'tamanhos') {
            $d += $r->validate(['surcharge_enabled' => 'required|boolean', 'surcharge' => ['required', 'regex:/^\d{1,6}(\.\d{1,2})?$/D']]);
            $d['surcharge_enabled'] = $r->boolean('surcharge_enabled');
        }
        if ($kind === 'tipos') {
            $d += $r->validate(['sort_order' => 'sometimes|required|integer|min:0|max:1000000']);
            if (! $record->exists && ! array_key_exists('sort_order', $d)) {
                $d['sort_order'] = min(1000000, (int) ProductType::max('sort_order') + 1);
            }
        }
        if ($kind !== 'tipos') {
            unset($d['default_price']);
        }
        DB::transaction(function () use ($kind, $r, $record, $d) {
            if ($kind === 'status') {
                OrderStatus::orderBy('id')->lockForUpdate()->get();
                if ($record->exists) {
                    $record->refresh();
                }
                $d['is_initial'] = $r->boolean('is_initial');
                $d['is_closed'] = $r->boolean('is_closed');
                if ($record->is_initial && (! $d['is_initial'] || ! $d['active'])) {
                    throw ValidationException::withMessages(['status' => 'Escolha outro status inicial antes de desativar este.']);
                }
                if ($d['is_initial']) {
                    $d['active'] = true;
                    OrderStatus::query()->update(['is_initial' => false]);
                }
            } else {
                unset($d['is_initial'], $d['is_closed']);
            }
            $record->fill($d)->save();
        });

        return back()->with('success', 'Cadastro salvo.');
    }
}

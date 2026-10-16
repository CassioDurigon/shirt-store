<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

class Cart
{
    public function lines(): array
    {
        $raw = session('cart', []);
        $products = Product::with(['type', 'variants.size', 'images', 'supplier.images'])->whereIn('id', array_column($raw, 'product_id'))->get()->keyBy('id');
        $lines = [];
        $extra = Money::cents(Setting::valueOf('personalization_price', '0.00'));
        foreach ($raw as $key => $row) {
            $p = $products->get($row['product_id']);
            $v = $p?->variants->firstWhere('id', $row['variant_id']);
            if (! $p || ! $p->active || ! $p->published || ! $p->type?->active || ! $v?->active || ! $v->size?->active || $p->cents() <= 0) {
                throw ValidationException::withMessages(['cart' => 'Um item não está mais disponível. Remova-o do carrinho e escolha novamente.']);
            }
            $sizeExtra = $v->size->surchargeCents();
            $base = $p->cents() + $sizeExtra;
            $addition = filled($row['custom_name']) || filled($row['custom_number']) ? $extra : 0;
            $lines[$key] = array_merge($row, ['product' => $p, 'variant' => $v, 'size_extra_cents' => $sizeExtra, 'unit_cents' => $base, 'extra_cents' => $addition, 'total_cents' => ($base + $addition) * $row['quantity']]);
        }

        return $lines;
    }

    public function quote(array $lines): string
    {
        return hash('sha256', json_encode(array_map(fn ($r) => [$r['product_id'], $r['variant_id'], $r['quantity'], $r['custom_name'], $r['custom_number'], $r['unit_cents'], $r['extra_cents']], $lines)));
    }

    public function add(array $data): void
    {
        $rows = session('cart', []);
        if (count($rows) >= 30) {
            throw ValidationException::withMessages(['cart' => 'Limite de 30 itens por pedido.']);
        }
        $rows[bin2hex(random_bytes(8))] = $data;
        session(['cart' => $rows]);
    }
}

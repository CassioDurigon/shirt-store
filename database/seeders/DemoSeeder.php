<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Size;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo disponível apenas em ambiente local/testing.');
        }
        $this->call(DatabaseSeeder::class);
        $type = ProductType::where('name', 'Camisa Torcedor')->first();
        foreach (['Joaçaba • Casa', 'Joaçaba • Visitante', 'Seleção • Edição verde', 'Clássica • Edição areia'] as $i => $name) {
            $p = Product::withTrashed()->firstOrCreate(['slug' => 'demonstracao-'.($i + 1)], ['name' => $name, 'description' => 'Produto de demonstração para testar a loja. Ilustração genérica; não representa um produto real do fornecedor.', 'product_type_id' => $type->id, 'category_id' => Category::first()->id, 'price' => '149.90', 'season' => '2026/27', 'audience' => 'Adulto', 'published' => true, 'active' => true, 'featured' => true]);
            if (! $p->wasRecentlyCreated) {
                continue;
            }
            foreach (Size::whereIn('name', ['P', 'M', 'G', 'GG'])->get() as $size) {
                $p->variants()->firstOrCreate(['size_id' => $size->id]);
            }
        }
    }
}

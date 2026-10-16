<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Club;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Size;
use App\Services\ClassifyImportedProduct;
use App\Services\PortugueseProductName;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PublishImportedCatalog extends Command
{
    protected $signature = 'catalog:publish-imported {--apply : Apply the reviewed classification}';

    protected $description = 'Classify pending supplier jerseys; preview by default, preserve published products.';

    public function handle(ClassifyImportedProduct $classifier, PortugueseProductName $names): int
    {
        $report = ['applied' => (bool) $this->option('apply'), 'published' => [], 'pending' => [], 'counts' => []];
        Product::where('published', false)->whereNotNull('supplier_product_id')->with('supplier')->chunkById(100, function ($products) use ($classifier, $names, &$report) {
            foreach ($products as $product) {
                $title = $product->supplier?->title ?? $product->name;
                $classification = $classifier->classify($title);
                $name = $names->make($title, $classification);
                if (! $classification || ! $names->isReviewed($name) || ! $product->supplier?->source_available || ! $product->supplier->images()->exists()) {
                    $report['pending'][] = ['id' => $product->id, 'title' => $title, 'name' => $name,
                        'reason' => ! $classification ? 'Tipo ou classificação não confirmados' : (! $names->isReviewed($name) ? 'Descrição exige revisão manual' : 'Origem indisponível ou sem imagens')];

                    continue;
                }
                if ($this->option('apply')) {
                    DB::transaction(function () use ($product, $classification, $name) {
                        $p = Product::lockForUpdate()->findOrFail($product->id);
                        if ($p->published) {
                            return;
                        }
                        $type = ProductType::firstOrCreate(['name' => $classification['type']], ['default_price' => $classification['price']]);
                        $type->update(['active' => true, 'default_price' => $classification['price']]);
                        $category = Category::firstOrCreate(['name' => $classification['category']]);
                        $club = Club::firstOrCreate(['name' => $classification['club']]);
                        $category->update(['active' => true]);
                        $club->update(['active' => true]);
                        $p->variants()->update(['active' => false]);
                        foreach ($classification['sizes'] as $sizeName) {
                            $size = Size::firstOrCreate(['name' => $sizeName], ['surcharge_enabled' => in_array($sizeName, ['3XL', '4XL']), 'surcharge' => in_array($sizeName, ['3XL', '4XL']) ? '15.00' : '0.00']);
                            $size->update(['active' => true]);
                            $p->variants()->updateOrCreate(['size_id' => $size->id], ['active' => true]);
                        }
                        $p->update(['name' => $name, 'product_type_id' => $type->id, 'category_id' => $category->id, 'club_id' => $club->id,
                            'price' => $classification['price'], 'season' => $classification['season'], 'active' => true, 'published' => true]);
                    });
                }
                $report['published'][] = ['id' => $product->id, 'title' => $title, 'name' => $name] + $classification;
                $report['counts'][$classification['type']] = ($report['counts'][$classification['type']] ?? 0) + 1;
            }
        });
        $path = 'catalog-reports/'.now()->format('Ymd-His').($this->option('apply') ? '-applied' : '-preview').'.json';
        Storage::disk('local')->put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->line(json_encode(['apply' => $report['applied'], 'counts' => $report['counts'], 'pending' => count($report['pending']), 'report' => Storage::disk('local')->path($path)], JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}

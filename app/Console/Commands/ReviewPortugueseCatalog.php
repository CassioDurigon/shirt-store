<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Size;
use App\Services\ClassifyImportedProduct;
use App\Services\ImportedSizeProfile;
use App\Services\PortugueseProductName;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReviewPortugueseCatalog extends Command
{
    protected $signature = 'catalog:review-portuguese {--apply}';

    protected $description = 'Review Portuguese names and supplier size ranges without publishing pending products';

    public function handle(ClassifyImportedProduct $classifier, PortugueseProductName $names, ImportedSizeProfile $sizes): int
    {
        $report = ['applied' => (bool) $this->option('apply'), 'reviewed' => 0, 'renamed' => 0, 'resized' => 0, 'kids_corrected' => 0, 'mixed' => [], 'products' => []];
        $sizeIds = Size::pluck('id', 'name');
        $kidsType = ProductType::where('name', 'Kit Infantil')->firstOrFail();
        $kidsCategory = Category::where('name', 'Infantil')->firstOrFail();
        Product::whereNotNull('supplier_product_id')->with(['supplier', 'type', 'variants.size'])->chunkById(100, function ($products) use ($classifier, $names, $sizes, $sizeIds, $kidsType, $kidsCategory, &$report) {
            foreach ($products as $product) {
                $original = $product->supplier->title;
                $classification = $classifier->classify($original);
                $profile = $sizes->parse($original);
                $newName = $names->make($original, $classification);
                $currentSizes = $product->variants->where('active', true)->map(fn ($v) => $v->size->name)->values()->all();
                $targetSizes = $profile['sizes'] ?: ($classification['sizes'] ?? $currentSizes);
                if ($profile['mixed']) {
                    $report['mixed'][] = $product->id;
                }
                $sizeChanged = array_diff($targetSizes, $currentSizes) || array_diff($currentSizes, $targetSizes);
                $kidsChanged = $classification && $profile['kids'] && ! $profile['mixed'] && $product->product_type_id !== $kidsType->id;
                $changes = ['name' => $newName];
                if ($classification) {
                    $changes['season'] = $classification['season'];
                }
                if ($kidsChanged) {
                    $changes += ['product_type_id' => $kidsType->id, 'category_id' => $kidsCategory->id, 'price' => '130.00'];
                }
                $report['reviewed']++;
                $report['renamed'] += $product->name !== $newName ? 1 : 0;
                $report['resized'] += $sizeChanged ? 1 : 0;
                $report['kids_corrected'] += $kidsChanged ? 1 : 0;
                $report['products'][] = ['id' => $product->id, 'original' => $original, 'before' => $product->name, 'after' => $newName, 'sizes' => $targetSizes, 'kids_corrected' => (bool) $kidsChanged, 'published' => $product->published];
                if ($this->option('apply')) {
                    DB::transaction(function () use ($product, $changes, $sizeChanged, $targetSizes, $sizeIds) {
                        $product->update($changes);
                        if ($sizeChanged) {
                            $product->variants()->update(['active' => false]);
                            foreach ($targetSizes as $name) {
                                $product->variants()->updateOrCreate(['size_id' => $sizeIds[$name]], ['active' => true]);
                            }
                        }
                    });
                }
            }
        });
        $path = 'catalog-reports/'.now()->format('Ymd-His').'-portuguese-'.($this->option('apply') ? 'applied' : 'preview').'.json';
        Storage::disk('local')->put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        unset($report['products']);
        $this->line(json_encode($report + ['report' => Storage::disk('local')->path($path)], JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}

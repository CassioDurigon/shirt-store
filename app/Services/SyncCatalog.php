<?php

namespace App\Services;

use App\Catalog\CatalogImportException;
use App\Catalog\CatalogProvider;
use App\Models\Product;
use App\Models\SupplierProduct;
use App\Models\SyncLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SyncCatalog
{
    public function __construct(private CatalogProvider $provider) {}

    public function run(?SyncLog $log = null): SyncLog
    {
        $lock = Cache::lock('yupoo-sync', (int) config('shop.sync_seconds', 600) + 120);
        if (! $lock->get()) {
            throw new \RuntimeException('Já existe uma sincronização em andamento.');
        }
        $startedAt = microtime(true);
        $stats = ['found' => 0, 'skipped' => 0, 'added' => 0, 'updated' => 0, 'unchanged' => 0, 'missing' => 0, 'errors' => 0];
        $messages = [];
        try {
            $log ??= SyncLog::create(['status' => 'running']);
            $log->update(['status' => 'running']);
            $albums = $this->provider->getAlbums();
            if (! $albums) {
                throw new \RuntimeException('empty');
            }
            $stats['found'] = count($albums);
            $seen = array_map(fn ($a) => (string) $a['id'], $albums);
            // Existing unseen availability is changed only after a complete, non-empty listing.
            $stats['missing'] = SupplierProduct::whereNotIn('external_id', $seen)->where('source_available', true)->update(['source_available' => false]);
            $existing = SupplierProduct::whereIn('external_id', $seen)->get()->keyBy('external_id');
            $stats['skipped'] = $existing->count();
            $albums = array_values(array_filter($albums, fn ($album) => ! $existing->has($album['id'])));
            $log->update($stats);
            // Failed albums also move to the back, so a bad first batch cannot starve the catalog.
            $attempts = array_intersect_key(Cache::get('yupoo-attempts', []), array_flip($seen));
            usort($albums, fn ($a, $b) => ($attempts[$a['id']] ?? $existing->get($a['id'])?->updated_at?->getTimestamp() ?? 0) <=> ($attempts[$b['id']] ?? $existing->get($b['id'])?->updated_at?->getTimestamp() ?? 0));
            $processed = 0;
            DB::table('supplier_products')->whereIn('external_id', $seen)->update(['last_seen_at' => now(), 'source_available' => true]);
            foreach (array_slice($albums, 0, config('shop.sync_albums')) as $album) {
                if (microtime(true) - $startedAt > config('shop.sync_seconds', 600) - 2) {
                    $messages[] = 'Limite de duração atingido. Execute novamente para continuar.';
                    break;
                }
                try {
                    $attempts[$album['id']] = microtime(true);
                    Cache::put('yupoo-attempts', $attempts, now()->addDays(30));
                    $processed++;
                    $detail = $this->provider->getAlbum((string) $album['id']);
                    $hash = hash('sha256', json_encode([$album, $detail]));
                    DB::transaction(function () use ($album, $detail, $hash, &$stats) {
                        $supplier = SupplierProduct::firstOrNew(['external_id' => (string) $album['id']]);
                        $new = ! $supplier->exists;
                        $changed = $supplier->content_hash !== $hash;
                        $suggestions = ['audience' => str_contains(strtolower($album['title']), 'kids') ? 'Infantil' : 'Adulto', 'type' => preg_match('/retro/i', $album['title']) ? 'Retrô' : (preg_match('/player/i', $album['title']) ? 'Camisa Player' : 'Revisar')];
                        $supplier->fill(['title' => $album['title'], 'url' => $album['url'], 'cover_url' => $album['cover'], 'content_hash' => $hash, 'suggestions' => $suggestions, 'source_available' => true, 'last_seen_at' => now()]);
                        $supplier->save();
                        $supplier->touch();
                        if ($changed) {
                            $supplier->images()->delete();
                            foreach ($detail['images'] as $i => $url) {
                                $supplier->images()->create(['url' => $url, 'position' => $i]);
                            }
                        }
                        if ($new) {
                            Product::create(['supplier_product_id' => $supplier->id, 'name' => mb_substr($album['title'], 0, 200), 'slug' => substr(Str::slug($album['title']) ?: 'camisa', 0, 170).'-'.$album['id'], 'published' => false, 'active' => true]);
                        }
                        $stats[$new ? 'added' : ($changed ? 'updated' : 'unchanged')]++;
                    });
                } catch (\Throwable $e) {
                    $stats['errors']++;
                    $messages[] = 'Falha ao processar álbum '.preg_replace('/[^0-9]/', '', (string) $album['id']).'. Verifique acesso e estrutura do fornecedor.';
                }
                $log->update($stats);
            }
            if (count($albums) > config('shop.sync_albums')) {
                $messages[] = 'Detalhes processados em lote limitado. Execute novamente para continuar pelos álbuns mais antigos.';
            }
            $log->update($stats + ['status' => $stats['errors'] || $processed < count($albums) ? 'partial' : 'success', 'messages' => $messages, 'finished_at' => now()]);
        } catch (\Throwable $e) {
            Log::warning('Falha na importação do catálogo', ['log_id' => $log?->id, 'exception' => get_class($e)]);
            if (! $log) {
                throw $e;
            }
            $stats['errors']++;
            $log->update($stats + ['status' => 'failed', 'messages' => ['Não foi possível concluir a listagem. Possível bloqueio, limite de páginas ou mudança do HTML. Revise a URL e tente via CLI.'], 'finished_at' => now()]);
            if ($e instanceof CatalogImportException) {
                $log->update(['messages' => [$e->getMessage().' Os produtos existentes foram preservados.']]);
            }
        } finally {
            $lock->release();
        }

        return $log;
    }
}

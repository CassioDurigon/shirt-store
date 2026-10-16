<?php

namespace App\Jobs;

use App\Models\SyncLog;
use App\Services\SyncCatalog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ImportCatalog implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $logId, public array $parameters) {}

    public function handle(SyncCatalog $sync): void
    {
        $previous = config('shop');
        config([
            'shop.import_url' => $this->parameters['yupoo_url'],
            'shop.sync_pages' => (int) $this->parameters['sync_pages'],
            'shop.sync_albums' => (int) $this->parameters['sync_albums'],
            'shop.sync_delay_ms' => (int) $this->parameters['sync_delay_ms'],
            // Allow the HTTP timeout, configured delay and persistence for every request.
            'shop.sync_seconds' => max(600, (int) ceil(
                ((int) $this->parameters['sync_pages'] + (int) $this->parameters['sync_albums'])
                * (15 + (int) $this->parameters['sync_delay_ms'] / 1000) + 120
            )),
        ]);
        try {
            $sync->run(SyncLog::findOrFail($this->logId));
        } finally {
            config(['shop' => $previous]);
        }
    }

    public function failed(?Throwable $exception): void
    {
        SyncLog::find($this->logId)?->update([
            'status' => 'failed', 'errors' => 1, 'finished_at' => now(),
            'messages' => ['Não foi possível executar a importação. Verifique se outra execução está em andamento e tente novamente.'],
        ]);
    }
}

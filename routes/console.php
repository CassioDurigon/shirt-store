<?php

use App\Models\User;
use App\Services\SyncCatalog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('admin:authorize {email?} {--revoke}', function () {
    $email = mb_strtolower($this->argument('email') ?: config('shop.admin_email') ?: '');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Informe um e-mail válido.');

        return 1;
    }
    if ($this->option('revoke')) {
        User::where('email', $email)->update(['active' => false]);
        $this->info('Acesso revogado.');

        return 0;
    }User::updateOrCreate(['email' => $email], ['name' => 'Administrador', 'active' => true]);
    $this->info('Administrador autorizado. Entre com a mesma conta Google.');
});
Artisan::command('yupoo:sync', function (SyncCatalog $sync) {
    try {
        $log = $sync->run();
        $this->info(json_encode($log->only(['id', 'status', 'found', 'added', 'updated', 'unchanged', 'missing', 'errors']), JSON_UNESCAPED_UNICODE));

        return $log->status === 'success' ? 0 : 1;
    } catch (Throwable $e) {
        $this->error('Sincronização ocupada ou indisponível.');

        return 1;
    }
});
if (config('shop.sync_enabled')) {
    Schedule::command('yupoo:sync')->dailyAt('03:00')->withoutOverlapping(60);
}

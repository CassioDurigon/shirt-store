<?php

use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (filled(config('app.key'))) {
    echo "APP_KEY existente preservada.\n";
    exit(0);
}
if ($app->configurationIsCached()) {
    throw new RuntimeException('Configuração cacheada sem chave. Revise o .env antes de continuar.');
}
exit($app->make(Kernel::class)->call('key:generate', ['--force' => true]));

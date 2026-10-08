<?php

// Runs before Laravel or RefreshDatabase can access any database.
require __DIR__.'/../vendor/autoload.php';

if (! is_dir(__DIR__.'/../tests')) {
    throw new RuntimeException('Restaure tests/ localmente antes de executar a suíte.');
}

$connection = getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? 'sqlite');
$database = getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? ':memory:');
if (! (($connection === 'sqlite' && $database === ':memory:') ||
    ($connection === 'mysql' && $database === 'loja_test' && getenv('DB_HOST') === 'mysql-test' && getenv('DB_USERNAME') === 'loja_test'))) {
    throw new RuntimeException('Testes permitidos apenas em SQLite :memory: ou no serviço isolado mysql-test/loja_test.');
}

$cache = getenv('APP_CONFIG_CACHE') ?: __DIR__.'/../bootstrap/cache/config.php';
if (is_file($cache)) {
    throw new RuntimeException('Não execute testes com configuração cacheada. Use scripts/test-mysql.ps1.');
}

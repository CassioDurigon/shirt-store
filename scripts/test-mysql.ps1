$ErrorActionPreference = 'Stop'
Push-Location (Split-Path $PSScriptRoot -Parent)
try {
    if (!(Test-Path tests/TestCase.php)) { throw 'tests/ não é versionado. Restaure a suíte local antes de testar; nenhum teste foi executado.' }
    docker compose --profile testing up -d --wait mysql-test
    if ($LASTEXITCODE -ne 0) { throw 'Falha ao iniciar MySQL exclusivo para testes.' }
    docker compose exec -T -u www-data -e APP_CONFIG_CACHE=/tmp/loja-test-config.php -e DB_CONNECTION=mysql -e DB_HOST=mysql-test -e DB_PORT=3306 -e DB_DATABASE=loja_test -e DB_USERNAME=loja_test -e DB_PASSWORD=isolated-test-only app php artisan test @args
    if ($LASTEXITCODE -ne 0) { throw 'A suíte MySQL falhou.' }
} finally {
    docker compose --profile testing rm --stop --force mysql-test
    if ($LASTEXITCODE -ne 0) { Write-Warning 'Não foi possível remover mysql-test; execute docker compose --profile testing rm --stop --force mysql-test.' }
    Pop-Location
}

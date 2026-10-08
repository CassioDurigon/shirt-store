$ErrorActionPreference = 'Stop'
Push-Location (Split-Path $PSScriptRoot -Parent)
function Invoke-Docker {
    docker @args
    if ($LASTEXITCODE -ne 0) { throw "Docker falhou: $($args -join ' ')" }
}
try {
    if (!(Test-Path .env)) { Copy-Item .env.example .env }
    Invoke-Docker compose up -d --build --wait
    Invoke-Docker compose exec -T app composer install --no-interaction --prefer-dist
    Invoke-Docker compose exec -T app php scripts/ensure-key.php
    Invoke-Docker compose exec -T app sh scripts/fix-permissions.sh
    Invoke-Docker compose exec -T -u www-data app php artisan migrate --seed --force
    Write-Host 'Loja disponível em http://localhost:8089'
} finally { Pop-Location }

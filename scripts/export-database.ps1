param([string]$OutputDirectory = 'backups')
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)
$destination = [IO.Path]::GetFullPath($OutputDirectory)
New-Item -ItemType Directory -Force -Path $destination | Out-Null
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$containerFile = "/tmp/loja-$stamp.sql"
$target = Join-Path $destination "loja-$stamp.sql"
# Write in the container, then copy bytes: PowerShell redirection can alter SQL encoding.
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --user="$MYSQL_USER" --single-transaction --quick --no-tablespaces --set-gtid-purged=OFF --default-character-set=utf8mb4 --hex-blob --result-file="$1" "$MYSQL_DATABASE"' sh $containerFile
if ($LASTEXITCODE -ne 0) { throw 'Falha ao exportar o banco.' }
docker compose cp "mysql:$containerFile" $target
if ($LASTEXITCODE -ne 0) { throw 'Falha ao copiar o backup.' }
docker compose exec -T mysql rm -- $containerFile
if ((Get-Item -LiteralPath $target).Length -eq 0) { throw 'Backup vazio.' }
$hash = (Get-FileHash -Algorithm SHA256 -LiteralPath $target).Hash.ToLower()
[IO.File]::WriteAllText("$target.sha256", "$hash  $([IO.Path]::GetFileName($target))`n", [Text.UTF8Encoding]::new($false))
Write-Output "Backup: $target"
Write-Output "SHA256: $hash"

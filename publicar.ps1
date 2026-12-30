# Monta publicar\painel.zip, pronto para enviar ao Plesk (com vendor, sem .env).
# Uso, na pasta painel:  .\publicar.ps1 [-Php C:\caminho\php.exe] [-Composer C:\caminho\composer.phar]
param(
    [string]$Php = "$env:USERPROFILE\.config\herd\bin\php83\php.exe",
    [string]$Composer = "$env:USERPROFILE\.config\herd\bin\composer.phar"
)
$ErrorActionPreference = 'Stop'
$saida = Join-Path $PSScriptRoot 'publicar'
$pasta = Join-Path $saida 'painel'
if (Test-Path $saida) { Remove-Item $saida -Recurse -Force }
New-Item -ItemType Directory $pasta | Out-Null

foreach ($d in 'app', 'bootstrap', 'config', 'lang', 'public', 'resources', 'routes', 'storage') {
    Copy-Item (Join-Path $PSScriptRoot $d) $pasta -Recurse
}
Copy-Item (Join-Path $PSScriptRoot 'artisan'), (Join-Path $PSScriptRoot 'composer.json'),
    (Join-Path $PSScriptRoot 'composer.lock'), (Join-Path $PSScriptRoot '.env.example') $pasta

# Nada de cache, sessão ou log desta máquina.
Get-ChildItem "$pasta\storage", "$pasta\bootstrap\cache" -Recurse -File -Force |
    Where-Object Name -ne '.gitignore' | Remove-Item -Force

$ErrorActionPreference = 'Continue'
& $Php $Composer install --working-dir=$pasta --no-dev --optimize-autoloader --prefer-dist --no-interaction --quiet
if ($LASTEXITCODE -ne 0) { throw 'O composer install falhou.' }
$ErrorActionPreference = 'Stop'

# O tar do Windows grava os caminhos com "/", que o servidor Linux entende.
& "$env:SystemRoot\System32\tar.exe" -a -c -f "$saida\painel.zip" -C $pasta .
if ($LASTEXITCODE -ne 0) { throw 'Falha ao criar o zip.' }
$mb = [math]::Round((Get-Item "$saida\painel.zip").Length / 1MB, 1)
Write-Host "Pronto: $saida\painel.zip ($mb MB)"

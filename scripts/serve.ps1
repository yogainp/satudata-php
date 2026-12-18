param(
    [int]$Port = 8000
)

$ErrorActionPreference = 'Stop'

$PHP = 'C:\Users\Yoga Indra Pamungkas\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe'
if (-not (Test-Path $PHP)) {
    $PHP = (Get-Command php -ErrorAction Stop).Source
}

$PROJECT = Split-Path -Parent $PSScriptRoot
$artisan = Join-Path $PROJECT 'artisan'

Set-Location $PROJECT

# Pastikan PostgreSQL lokal berjalan
$startDb = Join-Path $PSScriptRoot 'start-db.ps1'
if (Test-Path $startDb) {
    & $startDb
}

# Clear view & config cache agar Vite HMR selalu fresh (dev mode)
& $PHP $artisan view:clear   | Out-Null
& $PHP $artisan config:clear | Out-Null
Write-Host 'Cache cleared — dev mode' -ForegroundColor Cyan

# PHP_CLI_SERVER_WORKERS=4 — enables parallel request handling in php -S
$env:PHP_CLI_SERVER_WORKERS = 4

# Deteksi IP LAN aktif (bukan loopback) untuk akses dari jaringan kantor
$lanIP = (Get-NetIPAddress -AddressFamily IPv4 |
    Where-Object { $_.IPAddress -notlike '127.*' -and $_.PrefixOrigin -in 'Dhcp','Manual' } |
    Sort-Object -Property InterfaceIndex |
    Select-Object -First 1).IPAddress

if (-not $lanIP) { $lanIP = 'localhost' }

$env:VITE_HMR_HOST = $lanIP

Write-Host "LAN IP  : $lanIP"                  -ForegroundColor Magenta
Write-Host "Laravel : http://${lanIP}:${Port}" -ForegroundColor Green
Write-Host "Vite    : http://${lanIP}:5173"    -ForegroundColor Yellow
Write-Host 'Ctrl+C untuk stop Vite. PHP server di window terpisah.' -ForegroundColor Gray

Start-Process -FilePath $PHP -ArgumentList $artisan, 'serve', '--host=0.0.0.0', "--port=$Port" -WorkingDirectory $PROJECT

npm run dev

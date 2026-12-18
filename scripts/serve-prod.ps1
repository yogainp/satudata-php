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

# Hapus Vite hot file - kalau ada, Laravel redirect asset ke port 5173
$hotFile = Join-Path $PROJECT 'public\hot'
if (Test-Path $hotFile) {
    Remove-Item $hotFile -Force
    Write-Host 'Deleted public/hot - assets serve dari public/build/' -ForegroundColor Yellow
}

# Build aset otomatis jika public/build/manifest.json belum ada
$manifest = Join-Path $PROJECT 'public\build\manifest.json'
if (-not (Test-Path $manifest)) {
    Write-Host 'Build assets belum ada, menjalankan npm run build...' -ForegroundColor Yellow
    npm run build
}

& $PHP $artisan config:clear | Out-Null
& $PHP $artisan view:clear   | Out-Null

$lanIP = (Get-NetIPAddress -AddressFamily IPv4 |
    Where-Object { $_.IPAddress -notlike '127.*' -and $_.PrefixOrigin -in 'Dhcp','Manual' } |
    Sort-Object -Property InterfaceIndex |
    Select-Object -First 1).IPAddress

if (-not $lanIP) { $lanIP = 'localhost' }

Write-Host ''
Write-Host '  Mode   : PRODUCTION (built assets)' -ForegroundColor Cyan
Write-Host "  LAN IP : $lanIP"                    -ForegroundColor Magenta
Write-Host "  URL    : http://${lanIP}:${Port}"   -ForegroundColor Green
Write-Host '  Bagikan URL di atas ke PC kantor'   -ForegroundColor White
Write-Host ''

$env:PHP_CLI_SERVER_WORKERS = 4
& $PHP $artisan serve --host=0.0.0.0 --port=$Port

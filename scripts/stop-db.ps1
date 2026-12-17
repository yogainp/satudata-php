# Hentikan PostgreSQL lokal (portable, C:\Dev\pgsql).
$ErrorActionPreference = 'Stop'
$pgBin = 'C:\Dev\pgsql\bin'
$pgData = 'C:\Dev\pgsql\data'

if (-not (Test-NetConnection -ComputerName 127.0.0.1 -Port 5432 -InformationLevel Quiet -WarningAction SilentlyContinue)) {
    Write-Host 'PostgreSQL tidak berjalan.'
    exit 0
}

& (Join-Path $pgBin 'pg_ctl.exe') -D $pgData stop -m fast
Write-Host 'PostgreSQL dihentikan.'

# Start PostgreSQL lokal (portable, C:\Dev\pgsql) untuk pengembangan.
$ErrorActionPreference = 'Stop'
$pgBin = 'C:\Dev\pgsql\bin'
$pgData = 'C:\Dev\pgsql\data'
$log = Join-Path $pgData 'server.log'

if (-not (Test-Path (Join-Path $pgBin 'pg_ctl.exe'))) {
    Write-Error "PostgreSQL tidak ditemukan di $pgBin. Pastikan folder C:\Dev\pgsql hasil ekstrak binaries tersedia."
}

$running = Test-NetConnection -ComputerName 127.0.0.1 -Port 5432 -InformationLevel Quiet -WarningAction SilentlyContinue
if ($running) {
    Write-Host 'PostgreSQL sudah berjalan di 127.0.0.1:5432.'
    exit 0
}

Start-Process -FilePath (Join-Path $pgBin 'pg_ctl.exe') -ArgumentList @('-D', $pgData, '-l', $log, '-o', '"-p 5432"', 'start') -WindowStyle Hidden

for ($i = 0; $i -lt 30; $i++) {
    Start-Sleep -Milliseconds 500
    if (Test-NetConnection -ComputerName 127.0.0.1 -Port 5432 -InformationLevel Quiet -WarningAction SilentlyContinue) {
        Write-Host 'PostgreSQL berhasil dijalankan di 127.0.0.1:5432 (database: satudata_kalbar).'
        exit 0
    }
}

Write-Error "PostgreSQL gagal start dalam 15 detik. Cek log: $log"

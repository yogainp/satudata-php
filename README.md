# Satu Data Kalimantan Barat — PHP / Laravel

Penulisan ulang portal **Satu Data Kalimantan Barat** dari project Next.js (`C:\Dev\satudata`) ke **PHP 8.3 + Laravel 13 + PostgreSQL lokal**, dengan tampilan yang di-port dari desain existing (Tailwind CSS v4, Blade, Alpine.js, ECharts).

Halaman `/internal` tidak diport (diabaikan sesuai permintaan). Script ETL BPS/SIMDASI/harvest juga tidak diport — aplikasi membaca data yang sudah ada di PostgreSQL.

## Stack

- **Backend:** PHP 8.3, Laravel 13
- **Database:** PostgreSQL 17 lokal (portable binaries di `C:\Dev\pgsql`, data directory `C:\Dev\pgsql\data`, database `satudata_kalbar`)
- **Frontend:** Blade + Tailwind CSS v4 + Alpine.js + Apache ECharts + Lucide icons (Vite)
- **Ekspor:** CSV, Excel (PhpSpreadsheet), GeoJSON
- **Admin auth:** session Laravel + bcrypt terhadap tabel `officer_profiles`

## Database

Database lokal `satudata_kalbar` sudah berisi salinan skema + seluruh data dari Supabase existing:

- 567 dataset (565 statistik deret waktu, 1 direktori, 1 koleksi dokumen)
- 6.497 `data_records`, 80 organisasi, 7 topik, 108 kategori
- 811 jadwal rilis (`jadwal_rilis_opd`), 44 snapshot kualitas (`indicator_quality`)
- 46 tabel + view `indicator_observations` + function (`catalog_record_stats`, `search_datasets`, `ingest_data_records`, dll.)

Kredensial development ada di `.env` (user `postgres`, password `satudata_dev`, host `127.0.0.1:5432`).

### Menjalankan / menghentikan PostgreSQL lokal

```powershell
# Start (background)
powershell -ExecutionPolicy Bypass -File scripts/start-db.ps1

# Cek status
Test-NetConnection 127.0.0.1 -Port 5432 -InformationLevel Quiet

# Stop
powershell -ExecutionPolicy Bypass -File scripts/stop-db.ps1
```

Jika script start bermasalah, jalankan langsung di terminal terpisah:

```powershell
C:\Dev\pgsql\bin\postgres.exe -D C:\Dev\pgsql\data -p 5432
```

## Menjalankan Aplikasi

Cara cepat (otomatis menyalakan PostgreSQL lokal, membersihkan cache, dan mendeteksi IP LAN):

```powershell
# Mode dev (Laravel + Vite HMR, bisa diakses dari LAN)
powershell -ExecutionPolicy Bypass -File scripts/serve.ps1

# Mode produksi (built assets dari public/build/, cocok dibagikan ke PC kantor)
powershell -ExecutionPolicy Bypass -File scripts/serve-prod.ps1

# Opsional: pakai port lain jika port 8000 sedang dipakai project lain
powershell -ExecutionPolicy Bypass -File scripts/serve-prod.ps1 -Port 8001
```

Atau secara manual:

```powershell
composer install
npm install
# sesuaikan konfigurasi di .env (lihat .env.example)
php artisan serve --host=127.0.0.1 --port=8000
```

Untuk pengembangan aset frontend:

```powershell
npm run dev      # Vite dev server (hot reload)
npm run build    # build produksi ke public/build
```

Buka `http://127.0.0.1:8000`.

## Halaman

| Route | Keterangan |
| :--- | :--- |
| `/` | Beranda: hero search, KPI makro, topik, dataset unggulan + sparkline, pojok literasi + glosarium |
| `/dataset` | Katalog dataset: filter multifaset (topik, OPD, frekuensi, spasial, kategori, tahun), sort, pagination, direktori OPD, ekspor CSV |
| `/dataset/{slug}` | Detail dataset statistik: skor capaian, narasi NLG 3 nada (Eksekutif/Warga/Media) + TTS, grafik tren ECharts, komposisi kategori, peringkat 14 daerah, peta choropleth SVG, head-to-head, tabel interaktif + filter, metadata SDI, infografis PNG, mode paparan |
| `/dataset/{slug}` (nature khusus) | `DIRECTORY_CATALOG` → tampilan direktori; `DOCUMENT_COLLECTION` → koleksi dokumen + pratinjau PDF via proxy |
| `/analisis` | Analytics Hub: ringkasan tier kualitas A/B/C/D + daftar cerita analisis |
| `/analisis/{story}` | Story lintas-indikator (5 story): tren multi-seri, peringkat, peta tematik, head-to-head, tabel share, tabel YoY |
| `/jadwal-rilis` | Advance Release Calendar: statistik, tab 12 bulan, filter produsen/periodisasi/pencarian, tampilan kartu/tabel, modal detail, ekspor CSV |
| `/admin/login` | Login pengelola (NIP atau email + kata sandi) |
| `/admin` | Konsol admin: `?tab=overview`, `datasets` (toggle unggulan), `ingestion` (unggah CSV + validasi + preview), `topics` (tambah topik), `logs` (audit ingestion) |

## API Publik

- `GET /api/v1/datasets` (`?q=&topic=&frequency=`)
- `GET /api/v1/datasets/featured`
- `GET /api/v1/datasets/{slug}`
- `GET /api/v1/datasets/{slug}/export?format=csv|xlsx|geojson&year=`
- `GET /api/v1/search?q=&topic=&org=&limit=` (PostgreSQL FTS `search_datasets`, fallback skor in-memory)
- `GET /api/v1/topics`, `GET /api/v1/organizations`, `GET /api/v1/regions`, `GET /api/v1/regions/geojson`
- `GET /api/v1/release-calendar?page=&pageSize=&month=&producer=&periodicity=&search=`
- `GET /api/v1/release-calendar/{id}`, `GET /api/v1/release-calendar/export`
- `POST /api/v1/narrative/generate`, `GET /api/v1/pdf-proxy?url=`
- Facade CKAN: `GET /api/3/action/package_search`, `GET|POST /api/3/action/package_show`

Endpoint admin (wajib sesi login):

- `POST /api/v1/datasets/featured` — ubah status unggulan (single/batch) sesuai RBAC kurasi
- `POST /api/v1/topics` — tambah topik urusan
- `GET /api/v1/import-logs` — log ingestion
- `POST /api/v1/ingestion` — ingestion deret waktu (validasi + RPC `ingest_data_records`)
- `POST /api/v1/auth/login`, `POST /api/v1/auth/logout`, `GET /api/v1/auth/me`

## Akun Admin

Tabel `officer_profiles` berisi 6 akun pengelola (Walidata Diskominfo, Koordinator BAPPERIDA, 3 Admin OPD, Pembina BPS). Password sudah di-hash ulang dengan **bcrypt** dari kredensial rotasi 13 November 2026 yang tersimpan di folder lokal project lama (`C:\Dev\satudata\kredensial-lokal\`), jadi kredensial lama tetap dapat digunakan. Login memakai **NIP atau email**.

Contoh: `eko.prasetyo@kalbarprov.go.id` (Walidata, akses penuh) — kata sandi lihat dokumen kredensial lokal tersebut.

## Arsitektur Kode

```
app/
├── Http/Controllers/
│   ├── HomeController.php, CatalogController.php, DatasetController.php,
│   │   AnalyticsController.php, ReleaseCalendarController.php,
│   │   AdminAuthController.php, AdminController.php
│   └── Api/ DatasetApiController, CatalogApiController, ReleaseCalendarApiController,
│          CkanController, AdminApiController
├── Http/Middleware/AdminAuth.php
├── Services/ DatasetService, AnalyticsService, ReleaseCalendarService,
│             NarrativeService, SpatialService, CkanTransformer, ExportService, AuthService
├── Support/ Aggregation, AnalyticsCompute, StoryBuilder, AnalyticsRegistry,
│            IngestionValidator, Format, helpers.php
config/portal.php          # profil portal (kalbar/bappenas)
resources/views/           # Blade: home, catalog, dataset/*, analytics/*, release-calendar, admin/*
resources/js/app.js        # Alpine components + ECharts helpers
resources/css/app.css      # Tailwind v4 + design tokens
scripts/start-db.ps1, stop-db.ps1
```

Catatan:

- Cache baca (`DatasetService`, `AnalyticsService`, `ReleaseCalendarService`) memakai file cache TTL 1 jam dan di-flush otomatis setelah mutasi admin (featured, ingestion, topik).
- Tabel `datasets.is_featured` adalah sumber kebenaran status unggulan beranda (tanpa file override lokal).
- Ingestion memakai function PostgreSQL `ingest_data_records` (transaksi data_records + import_logs, upsert berdasarkan unique key 6 kolom).
- `indicator_quality` dibaca apa adanya dari snapshot existing; refresh kualitas tidak diport (di luar scope).

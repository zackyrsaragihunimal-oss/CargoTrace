# CargoTrace Maritime — Sistem Informasi Manajemen & Visibilitas Kargo Laut

**CargoTrace Maritime** adalah platform web dan REST API berbasis **Laravel 12** dan **MariaDB** yang dirancang khusus untuk manajemen, penjadwalan pelayaran, pemantauan kontainer, manifes/Bill of Lading (B/L), dan pelacakan pengiriman **kargo jalur laut** di koridor Nusantara (`Tol Laut`) serta pelabuhan internasional.

Proyek ini dikembangkan untuk pemenuhan tugas akhir akademik **Program Studi Sistem Informasi, Universitas Malikussaleh — Semester 3, Kelas A(2)**, dengan arsitektur berlapis, keamanan RBAC/IDOR ketat, antarmuka dwibahasa (**Bahasa Indonesia** default + **English**), dan integrasi sumber eksternal yang transparan.

---

## Ruang Lingkup Fungsional Utama

1. **Manajemen Armada, Pelabuhan & Pelayaran (`Master Maritime`)**:
   - **Armada Kapal (`/vessels`)**: Nomor IMO, MMSI, call sign, kapasitas TEU, bobot mati (DWT), kecepatan dinas, status operasional, dan status telemetri AIS.
   - **Pelabuhan Laut (`/ports`)**: 21 pelabuhan laut aktif (17 lokasi Indonesia & hub internasional) lengkap dengan UN/LOCODE, jumlah dermaga (`berth_count`), kedalaman draf (`max_draft_meters`), koordinat geografis, dokumentasi foto pelabuhan terverifikasi, serta integrasi cuaca maritim.
   - **Jadwal Pelayaran (`/voyages`)**: Rute pelayaran terstruktur (`ORIGIN`, urutan `TRANSIT` stop pada `voyage_stops`, dan `DESTINATION`) beserta jadwal ETD/ETA/ATD/ATA.
2. **Operasional Pengiriman Kargo Laut**:
   - **Pengiriman (`/shipments`)**: Manajemen booking laut (`FCL`/`LCL`/`BULK`/`RORO`), `Incoterms`, `Bill of Lading`, rincian barang (`shipment_items`), peta rute **Leaflet.js**, linimasa pelacakan kronologis, serta aturan keterlambatan deterministik (`ShipmentDelayService`).
   - **Kontainer ISO (`/containers`) & Manifes B/L (`/manifests`)**: Pengelolaan nomor kontainer, tipe (`20GP`, `40GP`, `40HC`, `20RF`, `40RF`), nomor segel, flag reefer/hazmat, status kepabeanan (`DRAFT`, `SUBMITTED`, `CLEARED`, `HOLD`), dan sinkronisasi otomatis `container_count`.
   - **Kendala & Notifikasi (`/exceptions`, `/notifications`)**: Pencatatan kendala manual/otomatis (`DEPARTURE_DELAY`), penugasan operator, audit trail (`audit_logs`), dan notifikasi dwibahasa melalui database serta **Laravel Reverb**.
3. **Intelijen Eksternal & Asisten Informasi**:
   - **Cuaca Pelabuhan (`Open-Meteo`)**: Suhu, kecepatan/arah angin, kelembapan, curah hujan, serta tinggi gelombang laut (*Open-Meteo Marine API*) dengan cache 15 menit yang tidak menyimpan error sementara dan membedakan badge `Live API` vs `Data Cache`.
   - **Berita Maritim (`/maritime-news`)**: Agregasi RSS resmi dari **gCaptain** dan **The Maritime Executive** setiap 5 menit melalui Laravel Scheduler (dengan deduplikasi hash URL/GUID).
   - **AIS Vessel Position (`AisService`)**: Mendukung mode simulasi demo yang dilabeli jujur (`SIMULATED / MOCK AIS`) serta arsitektur adapter real-time **Open Waters AIS** (REST snapshot & WebSocket worker `php artisan ais:stream-worker`).
   - **JEK Live Assistant**: Asisten FAQ dan ringkasan dasbor yang terisolasi sesuai role tanpa mengarang status atau koordinat kapal.

---

## Ringkasan Role Pengguna

| Role | Hak Akses Utama | Batasan Isolasi |
| :--- | :--- | :--- |
| **Administrator** | Manajemen penuh pengguna (`/admin/users`), kapal, pelabuhan, pelayaran, pengiriman, kontainer, manifes, penugasan operator, pembatalan/edit shipment, dan dasbor statistik global. | Tidak dapat menonaktifkan/menghapus diri sendiri atau admin aktif terakhir. |
| **Operator** | Mengelola voyage/kontainer/manifes pada shipment yang menjadi tanggung jawabnya, membuat shipment (otomatis terikat ke `operator_id` pembuat), mencatat milestone tracking, dan memperbarui status kendala yang ditugaskan kepadanya. | Hanya melihat & memproses shipment dengan `operator_id` miliknya serta kendala yang ditugaskan (`assigned_to`). |
| **Customer** | Memantau pengiriman, kontainer, manifes, jadwal voyage terkait, peta rute, cuaca pelabuhan, berita maritim, kendala pengiriman, dan notifikasi miliknya sendiri. | Terisolasi penuh pada `customer_id` miliknya (akses IDOR web maupun API mengembalikan `403 Forbidden`); tidak dapat membuat shipment/tracking. |

---

## Spesifikasi Teknologi

- **Backend**: PHP `8.2+` (terverifikasi pada `8.2.12`), Laravel `12.75.0`, Laravel Sanctum, Laravel Reverb.
- **Database**: MariaDB `10.4.32` / MySQL `8+` (`cargotrace_db`), SQLite `:memory:` untuk PHPUnit.
- **Frontend**: Blade Templates, Tailwind CSS `v4`, Vanilla JS, Vite `7.3.7`, Leaflet `1.9.4`, Chart.js `4.6.2`.
- **Pengujian**: PHPUnit `11.5.57` (`99 passed, 937 assertions`).

---

## Daftar Dokumentasi Proyek (12 Dokumen Akademik & Teknis)

| No | Dokumen | Tautan | Ringkasan Isi |
| :---: | :--- | :--- | :--- |
| 1 | **README Utama** | [README.md](README.md) | Ringkasan eksekutif, fitur inti, tech stack, instalasi cepat, dan indeks dokumen. |
| 2 | **Dokumentasi Teknis** | [docs/TECHNICAL_DOCUMENTATION.md](docs/TECHNICAL_DOCUMENTATION.md) | Spesifikasi komponen Laravel, services, policies, middlewares, dan Artisan commands. |
| 3 | **Arsitektur Sistem** | [docs/SYSTEM_ARCHITECTURE.md](docs/SYSTEM_ARCHITECTURE.md) | Diagram alur permintaan, arsitektur berlapis, state machine tracking, dan pipeline data eksternal. |
| 4 | **Dokumentasi Basis Data** | [docs/DATABASE_DOCUMENTATION.md](docs/DATABASE_DOCUMENTATION.md) | ERD Mermaid, kamus data lengkap 25 tabel MariaDB, foreign key, dan hasil audit integritas. |
| 5 | **Dokumentasi API** | [docs/API_DOCUMENTATION.md](docs/API_DOCUMENTATION.md) | Referensi endpoint REST API (`/api/*`), Sanctum auth, channel Reverb, dan koleksi Postman. |
| 6 | **Manual Pengguna** | [docs/USER_MANUAL.md](docs/USER_MANUAL.md) | Panduan penggunaan fitur harian, pelacakan kargo laut, filter/pencarian, dan JEK Assistant. |
| 7 | **Panduan Admin, Operator & Customer** | [docs/ADMIN_OPERATOR_CUSTOMER_GUIDE.md](docs/ADMIN_OPERATOR_CUSTOMER_GUIDE.md) | Alur kerja terstruktur dan skenario operasional langkah demi langkah per peran + skenario demo. |
| 8 | **Dokumentasi Keamanan** | [docs/SECURITY_DOCUMENTATION.md](docs/SECURITY_DOCUMENTATION.md) | Model otorisasi RBAC, mitigasi IDOR, audit `composer audit`, header keamanan, dan manajemen rahasia. |
| 9 | **Dokumentasi Pengujian** | [docs/TESTING_DOCUMENTATION.md](docs/TESTING_DOCUMENTATION.md) | Hasil lengkap PHPUnit (`99 passed / 937 assertions`), Vite build, PHP lint, dan Browser E2E CDP. |
| 10 | **Panduan Deployment & Hosting Gratis** | [docs/DEPLOYMENT_GUIDE.md](docs/DEPLOYMENT_GUIDE.md) | Checklist produksi, setup XAMPP/VPS, dan analisis realistis hosting gratis (anggaran Rp0). |
| 11 | **Panduan Troubleshooting** | [docs/TROUBLESHOOTING.md](docs/TROUBLESHOOTING.md) | Penanganan masalah umum MariaDB, Vite manifest, Open-Meteo/AIS timeout, dan rate limiting. |
| 12 | **Laporan Penyelesaian Proyek** | [docs/PROJECT_COMPLETION_REPORT.md](docs/PROJECT_COMPLETION_REPORT.md) | Rekap audit menyeluruh, perbaikan yang diimplementasikan, gap transparan, dan metrik kesiapan. |

- Status perkembangan proyek terkini dan metrik bukti lengkap juga tercatat pada [CARGOTRACE_COMPLETION_STATUS.md](CARGOTRACE_COMPLETION_STATUS.md).
- Referensi atribusi foto pelabuhan resmi tersedia pada [docs/MARITIME_IMAGE_SOURCES.md](docs/MARITIME_IMAGE_SOURCES.md) dan koleksi REST pada [docs/API_POSTMAN_COLLECTION.json](docs/API_POSTMAN_COLLECTION.json).

---

## Panduan Menjalankan Proyek Secara Lokal (Windows / XAMPP)

### 1. Prasyarat
- XAMPP dengan PHP `>= 8.2` dan MariaDB aktif pada port standar (`3306`).
- Composer dan Node.js / npm.

### 2. Instalasi & Konfigurasi Awal
```powershell
cd C:\xamp\htdocs\CargoTrace
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```
Sesuaikan pengaturan database (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) pada berkas `.env` lokal Anda tanpa pernah menyimpannya ke Git.

### 3. Migrasi Database & Data Master
```powershell
php artisan migrate
php artisan db:seed
```
Untuk mengisi dataset simulasi akademik (`52 customer`, `8 kapal`, `6 voyage`, `55+ pengiriman maritim`, `82 kontainer`, `55 manifes`):
```powershell
php artisan db:seed --class=MaritimeDemoSeeder
```
> **Catatan Keamanan:** Jangan gunakan `php artisan migrate:fresh` atau `db:wipe` pada database berisi data aktif. Gunakan perintah `php artisan cargotrace:create-user` untuk membuat akun Administrator/Operator secara interaktif tanpa menuliskan password di kode atau repositori.

### 4. Kompilasi Aset & Menjalankan Server
```powershell
npm.cmd run build
php -S 127.0.0.1:8000 -t public dev-server-router.php
```
Opsional untuk sinkronisasi berita RSS & WebSocket lokal:
```powershell
php artisan maritime:news-sync --force
php artisan reverb:start
```

### 5. Menjalankan Pengujian Otomatis
```powershell
php artisan test --no-ansi
```

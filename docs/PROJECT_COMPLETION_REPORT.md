# Laporan Penyelesaian Proyek — CargoTrace Maritime

Laporan ini disusun berdasarkan hasil audit langsung kode sumber, struktur database `cargotrace_db`, eksekusi pengujian otomatis PHPUnit, kompilasi aset frontend, serta verifikasi browser Chromium headless pada proyek **CargoTrace Maritime** (`C:\xamp\htdocs\CargoTrace`).

---

## 1. Ringkasan Audit Awal & Kondisi Repositori

- **Identitas Repositori**: `zackyrsaragihunimal-oss/CargoTrace.git` (branch `master`), lingkungan XAMPP Windows dengan **PHP `8.2.12`**, **Laravel `12.75.0`**, **MariaDB `10.4.32`**, **Node / Vite `7.3.7`**.
- **Cadangan Pramodifikasi**: Sebelum melakukan perubahan kode apa pun pada tahap penyelesaian akhir, dibuat cadangan database MariaDB penuh (`database/backups/cargotrace_db_20261207_pre_final.sql`, 212.449 byte) dan cadangan arsip kode sumber (`CargoTrace_src_backup_20261207.zip` pada direktori scratch). Seluruh file backup sebelumnya dipertahankan utuh.
- **Database Terverifikasi (08 Des 2026)**: `29` migrasi berstatus `[Ran]`. Database lokal memuat **52 pengguna** (`admin1@gmail.com` utuh), 5 carrier, 25 lokasi (21 pelabuhan laut aktif), 8 kapal, 6 voyage, 55 pengiriman, 82 kontainer, 55 manifes, 148 event pelacakan, 17 kendala, dan 41 artikel berita maritim tersinkron.

---

## 2. Daftar Masalah yang Ditemukan & Perbaikan yang Diimplementasikan

| Prioritas | Temuan Audit | Perbaikan Nyata yang Dikerjakan | Berkas Terkait |
| :---: | :--- | :--- | :--- |
| **P1 (Tinggi)** | Operator yang membuat shipment sendiri (web & API) mendapat `operator_id = null`, sehingga langsung terblokir `403` saat membuka pengiriman yang baru dibuatnya; serta `voyage_id` tidak otomatis mewariskan `vessel_id`. | Otomatis menetapkan `operator_id` ke user pembuat jika role pembuat adalah `operator`, mewariskan `vessel_id` dari `Voyage` terkait jika kosong, serta memprioritaskan pelabuhan laut di dropdown `create()`. | `app/Http/Controllers/ShipmentController.php`, `app/Http/Controllers/Api/ShipmentApiController.php` |
| **P1 (Tinggi)** | `ExternalWeatherService` menyimpan respons error HTTP (mis. 503/timeout) ke dalam cache 15 menit dan tidak menandai apakah data berasal dari cache atau fetch langsung. | Mengubah logika caching agar hanya payload valid (`available === true`) yang di-cache, serta menambahkan metadata `is_cached` & `fetched_at` yang ditampilkan jujur (`Live API` vs `Data Cache`) di kartu cuaca. | `app/Services/ExternalWeatherService.php`, `resources/views/components/maritime/weather-card.blade.php`, `lang/{id,en}/shipments.php` |
| **P1 (Tinggi)** | Pemindahan kontainer antar-pengiriman di `ContainerController::update()` tidak memperbarui ulang `container_count` pada pengiriman sebelumnya. | Menyimpan `$previousShipmentId` sebelum update, mewarisi `voyage_id`, dan menghitung ulang `container_count` untuk pengiriman lama maupun baru. | `app/Http/Controllers/ContainerController.php` |
| **P1 (Tinggi)** | Beberapa endpoint API (`ResourceApiController::storeCarrier/storeLocation`, `ShipmentApiController::destroy`, dan store endpoint kontainer/manifes/pelabuhan/voyage) belum seluruhnya menerapkan guard controller eksplisit atau pencatatan `AuditLogService`. | Menambahkan `abort_unless($request->user()->isAdmin(), 403)` pada `ResourceApiController`, `can('delete', $shipment)` pada `ShipmentApiController::destroy()`, dan mencatat `AuditLogService` di API store endpoints. | `app/Http/Controllers/Api/{Resource,Shipment,Container,Manifest,Port,Voyage}ApiController.php` |
| **P2 (Sedang)** | Placeholder lokasi tracking menyebut `"Gudang Medan"` (kurang tepat untuk domain murni kargo laut) serta empty state berita pada halaman pelabuhan menyebut feed offline saat feed global sebenarnya `ACTIVE`. | Memperbarui placeholder menjadi `"Contoh: Pelabuhan Belawan Medan"` / `"Belawan Port Terminal, Medan"` dan menambahkan pesan kosong khusus pelabuhan (`port_empty_title` / `port_empty_description`). | `lang/{id,en}/shipments.php`, `lang/{id,en}/maritime.php`, `resources/views/components/maritime/news-live-feed.blade.php` |
| **P2 (Sedang)** | Berkas `.bak` dan folder `/database/backups/` belum masuk pengecualian `.gitignore`. | Menambahkan `*.bak` dan `/database/backups/` ke `.gitignore` tanpa menghapus backup di disk. | `.gitignore` |
| **QA Test** | Perlunya verifikasi alur bisnis maritim 16 langkah secara menyeluruh dari ujung ke ujung plus non-caching error cuaca. | Menambahkan suite `tests/Feature/EndToEndBusinessWorkflowTest.php` dengan 4 skenario uji terintegrasi web & API. | `tests/Feature/EndToEndBusinessWorkflowTest.php` |
| **P0 (Kritis)** | `bootstrap/app.php` dan `config/cargotrace.php` memiliki baris kosong sebelum `<?php` yang memicu output dini dan menggagalkan pengiriman `Set-Cookie` serta security headers di runtime tanpa output buffering. | Menghapus baris kosong awal pada `bootstrap/app.php`, `config/cargotrace.php`, dan 5 migrasi awal serta memaksa skema HTTPS di produksi melalui `URL::forceScheme('https')`. | `bootstrap/app.php`, `config/cargotrace.php`, `app/Providers/AppServiceProvider.php` |
| **P1 (Tinggi)** | Halaman `/reports` (PDF/CSV) dan `/settings` GUI belum tersedia, gambar hero/JEK login tersembunyi di mobile, peta Indonesia tersembunyi bila pengiriman `0`, dan tanggal berita masa depan berpotensi lolos. | Membangun modul `/reports` + `SimplePdfService`, modul `/settings` + tabel `app_settings`, hero & foto responsif di mobile, peta pelabuhan Indonesia selalu aktif, penanda `DATA DEMO`/`OPERASIONAL`, dan penolakan tanggal berita masa depan. | `app/Http/Controllers/{Report,Settings}Controller.php`, `app/Services/SimplePdfService.php`, `app/Models/AppSetting.php`, `resources/views/{reports,settings}/index.blade.php`, `resources/css/app.css` |

---

## 3. Penilaian Status Modul & Keterbatasan Transparan

- **Modul Berfungsi Penuh & Terverifikasi**: Autentikasi & Keamanan Sesi, Manajemen Pengguna (`Admin`), Customer Visibility, Manajemen Kapal, Pelabuhan Indonesia & Global, Voyage & Port Calls, Shipment & Bill of Lading, Kontainer ISO, Manifes Kepabeanan, Tracking State Machine, Deteksi Keterlambatan & Exception, Notifikasi Dwibahasa + Reverb Broadcast, Peta Rute & Pelabuhan Leaflet Indonesia, Cuaca Pelabuhan (Open-Meteo Live + Cache), Berita Maritim RSS (gCaptain & The Maritime Executive setiap 5 menit dengan proteksi tanggal masa depan), JEK Live Assistant, **Laporan & Ekspor (`/reports` CSV/PDF)**, dan **Pengaturan (`/settings`)**.
- **AIS Real-Time**: `OpenWatersAisProvider::fetchAreaSnapshot` teruji terhubung langsung (LIVE `OPENWATERS_OK`, 37 kapal anonim di koridor Tanjung Priok pada uji CLI), sementara driver default mempertahankan `mock` (`SIMULATED / MOCK AIS`) secara jujur hingga operator mengaktifkan `CARGOTRACE_AIS_DRIVER=openwaters`.
- **Pembatasan Kebijakan Sengaja**:
  - **Customer Self-Booking Creation**: Dibatasi sengaja (`403 Forbidden`) sesuai kebijakan bisnis dan kontrak pengujian proyek (`ShipmentTest`) — pembuatan pengiriman dikelola oleh Admin & Operator.

---

## 4. Metrik Kesiapan Berbasis Bukti

*(Nilai akurat terverifikasi pasca-eksekusi akhir PHPUnit, Vite Build, dan Browser E2E — lihat ringkasan metrik di [CARGOTRACE_COMPLETION_STATUS.md](../CARGOTRACE_COMPLETION_STATUS.md)).*

# Dokumentasi Pengujian (QA & Verifikasi Otomatis) — CargoTrace Maritime

Dokumen ini mencatat seluruh bukti pengujian yang dijalankan secara nyata pada repositori **CargoTrace Maritime**, mencakup pemeriksaan sintaks PHP, kompilasi Blade & Vite, suite PHPUnit (Unit & Feature E2E), serta verifikasi browser Chromium headless (Desktop & Mobile).

---

## 1. Ringkasan Eksekusi Pengujian Terbaru

| Jenis Pemeriksaan | Perintah / Alat | Cakupan | Hasil Terverifikasi |
| :--- | :--- | :--- | :--- |
| **PHP Syntax Lint** | `php -l` seluruh `.php` di `app/`, `routes/`, `tests/`, `database/` | Seluruh berkas PHP proyek | **`PHP lint errors: 0`** |
| **Composer Security Audit** | `composer audit` | Dependensi PHP di `composer.lock` | **`No security vulnerability advisories found`** |
| **Blade View Cache** | `php artisan view:cache && php artisan view:clear` | Seluruh template Blade | **Sukses tanpa error kompilasi** |
| **Frontend Production Build** | `cmd /c "npm run build"` (`vite v7.3.7`) | 81 modul JS/CSS + Tailwind v4 + Leaflet + Chart.js | **Sukses (`built in 3.46s`, exit code `0`)** |
| **PHPUnit Automated Suite** | `php artisan test --no-ansi` | 21 test class (Unit + Feature + RBAC + E2E + Reports/Settings) | **`104 passed`, `0` gagal, `0` skipped** |
| **Headless Browser QA (Desktop + Mobile)** | Chrome Headless CDP (`1440x900`, `390x844`, `360x780`) | Login mobile hero, Admin/Operator/Customer dashboards, Charts & Leaflet Map, `/reports` + unduh CSV/PDF, `/settings`, Shipments, Vessels, Ports, Admin Users, News | **`0` console/HTTP error, `0` broken images, `overflowX <= 0`, PDF `%PDF-1.4` & CSV `200` terverifikasi** |

---

## 2. Daftar Suite Pengujian PHPUnit (`tests/`)

### Pengujian Unit (`tests/Unit/`)
1. `ExampleTest`: Sanity assertion dasar.
2. `MaritimeServicesTest` (6 test): AIS unconfigured key non-fabrication, klasifikasi kesegaran (`LIVE`/`DELAYED`/`STALE`/`UNAVAILABLE`), isolasi `MockAisProvider`, parsing & deduplikasi RSS `MaritimeNewsService`, integrasi marine metrics `ExternalWeatherService`, dan koordinat peta `ShipmentMapService`.
3. `OpenWatersPayloadMapperTest` (5 test): Mapping GeoJSON REST, mapping WebSocket & penanganan nilai sentinel ITU AIS (`Sog >= 102.3`, `Cog >= 360`, `Heading == 511`), penolakan koordinat `(0,0)` / MMSI invalid / timestamp korup, clamping bounding box batas tier gratis, serta parsing frame Ping/Pong/Close WebSocket.

### Pengujian Fitur & End-to-End (`tests/Feature/`)
4. `AdminUserManagementTest` (3 test): Pembatasan non-admin, CRUD user tanpa kebocoran password ke `audit_logs`, blokir penonaktifan diri & admin aktif terakhir.
5. `ApiEndpointsTest` (4 test): Auth register/login/logout API, CRUD shipment + filtering API, tracking/exception/resource API, serta proteksi `422` hapus shipment bersejarah.
6. `AuthSecurityTest` (3 test): Blokir eskalasi role saat registrasi, blokir login akun non-aktif, auto-logout sesi aktif yang dinonaktifkan.
7. `DashboardTest` (3 test): Isolasi konten dasbor untuk Admin, Operator, dan Customer.
8. `EndToEndBusinessWorkflowTest` (4 test baru hasil audit):
   - Alur bisnis maritim lengkap Admin -> Operator -> Customer (Port -> Vessel -> Voyage dengan transit stop -> Shipment auto-mewarisi `vessel_id` -> Container sinkronisasi `container_count` saat dipindah antar-shipment -> Manifest -> Assign Operator -> Milestone `BOOKING_CONFIRMED` s.d. `DELIVERED` -> Auto `DEPARTURE_DELAY` exception & notifikasi -> Penugasan & resolusi exception -> Isolasi Customer vs Other Customer `403`).
   - Kepemilikan otomatis `operator_id` dan visibilitas web/API saat Operator membuat shipment sendiri.
   - Otorisasi `isAdmin()` & pencatatan `audit_logs` pada endpoint API carrier & port.
   - Uji `Http::fakeSequence` memverifikasi error HTTP 503 Open-Meteo tidak di-cache, pemulihan sukses menghasilkan `is_cached = false`, dan panggilan berikutnya menghasilkan `is_cached = true`.
9. `ExampleTest` (1 test): Redirect tamu ke `/login`.
10. `ExceptionManagementTest` (5 test): Isolasi exception customer, pembatasan assign/update oleh customer, penugasan oleh admin, pembatasan lintas-operator, serta penyelesaian dengan audit log.
11. `ExtendedFeaturesTest` (5 test): Pencatatan exception manual, dasbor dwibahasa + JEK + peta, non-fabrikasi koordinat event kosong, fallback cuaca offline pada detail shipment, serta line items opsional.
12. `MaritimeModulesTest` (4 test): CRUD web vessel/port/voyage/container, isolasi container & manifest lintas customer/operator, aliran milestone maritim ke `TrackingService`, dan idempotensi `MaritimeDemoSeeder` (`>= 50` customer).
13. `MaritimeNewsLiveTest` (4 test): Parsing RSS2 & Atom, deduplikasi GUID/URL tanpa broadcast ulang, retensi artikel lama saat feed offline, widget berita & jadwal command.
14. `NotificationControllerTest` (4 test) & `NotificationServiceTest` (5 test): Isolasi notifikasi milik sendiri, mark read/all read, broadcast payload, dan terjemahan pesan notifikasi `ID`/`EN`.
15. `OpenWatersAisTest` (4 test): Pengambilan & deduplikasi snapshot Open Waters vs isolasi mock, klasifikasi status (`NO_COVERAGE`/`OFFLINE`/`DELAYED`/`STALE`/`MOCK`), eksekusi worker REST + WS stream mock dengan reconnect, serta RBAC tanpa kebocoran API key.
16. `OperatorAssignmentTest` (2 test): Penugasan operator oleh admin + audit log, penolakan non-admin (`403`).
17. `RbacSecurityTest` (6 test): Isolasi operator web & API, nol kebocoran fallback dasbor operator, stateful session SPA assign operator, rate limiting `429` pada `/api/login`, reset password mencabut token, dan otorisasi channel WebSocket.
18. `ShipmentTest` (5 test) & `ShipmentUpdateAuthorizationTest` (4 test): ETA awal, isolasi customer, larangan customer membuat shipment (`403`), serta hak update khusus Admin.
19. `TrackingEventTest` (17 test): Seluruh aturan transisi status, pergeseran ETA & ambang exception `DEPARTURE_DELAY` (di bawah ambang, tepat di ambang, 8 jam), anti-duplikasi exception, transit vs tujuan, validasi kronologi waktu, penguncian status terminal `DELIVERED`, serta pembatasan akses customer.
20. `UiRedesignRenderTest` (4 test): Render halaman split login/register, seluruh view admin tanpa monolith inline CSS, halaman error maritim `403`/`404`/`419`/`500`, serta rendering menu spesifik Operator dan Customer.
21. `ReportsAndSettingsTest` (5 test baru):
    - Penegakan RBAC `/reports`, filter dataset `demo`/`operational`, pencegahan CSV formula injection (`'=...`), serta verifikasi binary `%PDF-1.4` `application/pdf`.
    - Halaman `/settings` lintas peran, update profil/bahasa & password (revokasi token + `current_password`), blokir `403` non-admin di `/settings/system`, serta pembacaan `AppSetting` di `ShipmentDelayService`.
    - Penolakan tanggal berita masa depan invalid di `MaritimeNewsService` & scope `publishedVisible()`.
    - Tampilan `0` shipment di dasbor (empty state Doughnut + peta pelabuhan Indonesia tetap tampil + hero/JEK login mobile).
    - Non-caching error Open-Meteo `503` dan parsing GeoJSON `OpenWatersAisProvider::fetchAreaSnapshot`.

---

## 3. Verifikasi Browser Headless Chrome CDP (Desktop `1440x900` & Mobile `390x844`)

Selama QA browser akhir pada server lokal sementara (`http://127.0.0.1:8096`) sebelum pembersihan data uji sementara:
- **Lintas Role (16 screenshot)**: `/login`, `/dashboard` (Admin desktop, Admin mobile `390x844`, Operator, Customer), `/vessels/1`, `/ports/4` (menampilkan cuaca Open-Meteo `Live API` `27.7°C`, tinggi gelombang `0.24 m`), `/voyages/1`, `/shipments/create`, `/shipments/65` (tampilan Admin, Operator beserta placeholder `Contoh: Pelabuhan Belawan Medan`, dan Customer), `/containers/83`, `/manifests/56`, `/maritime-news`, dan `/exceptions`.
- **Alur Interaktif (10 screenshot tambahan)**: Switch bahasa `ID` -> `EN` (`"Welcome back, QA Maritime Admin."`) -> `ID`, interaksi tombol JEK Assistant, paginasi `/shipments?page=2` & `/admin/users?page=2`, pencarian `/shipments?search=CT-MAR-2026-001`, filter kontainer `size_type=40HC`, pengiriman form Create Vessel & Edit Vessel (`/vessels/9` berhasil disimpan & diubah), lalu tombol Keluar (`/login`).
- Seluruh halaman uji mencatat `0` error konsol JavaScript, `0` kegagalan HTTP/network resource, `0` broken images, dan `overflowX <= 0` termasuk pada viewport ponsel `390px`. Akun uji sementara (`qa.*@cargotrace.test`) dan rekaman uji telah dibersihkan kembali dari `cargotrace_db`.

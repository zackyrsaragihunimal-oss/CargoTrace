# Dokumentasi Teknis — CargoTrace Maritime

Dokumen ini menjelaskan implementasi teknis internal **CargoTrace Maritime** pada repositori `C:\xamp\htdocs\CargoTrace` berdasarkan kondisi kode sumber terverifikasi per Desember 2026.

---

## 1. Struktur Direktori Utama

| Path | Peran Teknis |
| :--- | :--- |
| `app/Http/Controllers/` | 20 web controller (termasuk `ReportController`, `SettingsController`, `Admin/UserManagementController`, `Auth/`, serta controller domain maritim) |
| `app/Http/Controllers/Api/` | 12 API controller REST berbasis Laravel Sanctum (`ShipmentApiController`, `VesselApiController`, `PortApiController`, `VoyageApiController`, `ContainerApiController`, `ManifestApiController`, `ExceptionApiController`, `TrackingApiController`, `UserApiController`, `ResourceApiController`, `MaritimeIntelApiController`, `AuthController`) |
| `app/Http/Middleware/` | `EnsureUserHasRole`, `EnsureUserIsActive`, `SecurityHeadersMiddleware`, `SetLocaleMiddleware` |
| `app/Models/` | 17 model Eloquent domain maritim (termasuk `AppSetting`, `User`, `Carrier`, `Location`, `Vessel`, `Voyage`, `VoyageStop`, `Shipment`, `ShipmentItem`, `Container`, `Manifest`, `TrackingEvent`, `ShipmentException`, `VesselPosition`, `MaritimeNews`, `Notification`, `AuditLog`) |
| `app/Policies/` | 8 policy otorisasi (`UserPolicy`, `ShipmentPolicy`, `ShipmentExceptionPolicy`, `NotificationPolicy`, `VesselPolicy`, `VoyagePolicy`, `ContainerPolicy`, `ManifestPolicy`) |
| `app/Services/` | 10 layanan domain (termasuk `SimplePdfService`) + folder `Ais/` (`MockAisProvider`, `OpenWatersAisProvider`, `OpenWatersPayloadMapper`, `OpenWatersWebSocketClient`, `UnconfiguredAisProvider`) |
| `app/Events/` | `AdminDashboardStatsUpdated`, `NotificationCreated`, `MaritimeNewsUpdated` |
| `app/Console/Commands/` | `CreateCargoTraceUser`, `SyncMaritimeNews`, `RunOpenWatersAisWorker`, `ReconcileDepartureDelays` |
| `config/` | `cargotrace.php`, `maritime_media.php`, `reverb.php`, `sanctum.php`, beserta konfigurasi standar Laravel 12 |
| `lang/id/` & `lang/en/` | Kamus lokalisasi dwibahasa (`shipments.php`, `maritime.php`, `notifications.php`, `jek.php`, `app.php`, `auth.php`) |
| `resources/views/` | Blade templates terpadu (layouts, dashboards, auth, shipments, reports, settings, maritime modules, error pages `403/404/419/500`, komponen `ct-*`) |
| `tests/` | Suite PHPUnit (`Unit/` & `Feature/`), total 104 test case |

---

## 2. Pipeline Middleware & Bootstrapping (`bootstrap/app.php`)

- **Web Pipeline**: Dilindungi oleh autentikasi sesi Laravel, validasi akun aktif (`active` -> `EnsureUserIsActive`), dan pembatasan peran (`role:...` -> `EnsureUserHasRole`).
- **API Pipeline**: Mengaktifkan `statefulApi()` (Sanctum) dengan alias middleware `role`, `active`, dan `locale` (`SetLocaleMiddleware`), ditambah `SecurityHeadersMiddleware` pada seluruh respons web/API.
- **Lokalisasi Otomatis (`SetLocaleMiddleware`)**:
  1. Memprioritaskan `user->preferred_language` bila pengguna sudah login (`id` atau `en`).
  2. Menggunakan session `locale` pada web atau header `Accept-Language` pada permintaan API.
  3. Default fallback aplikasi adalah `'id'` (Bahasa Indonesia).

---

## 3. Lapisan Service & Logika Domain

### 3.1 `TrackingService`
Menangani pencatatan `TrackingEvent` di dalam transaksi database dengan penguncian baris pesimistis (`lockForUpdate()`):
- **Validasi Kronologi**: Menolak `event_at` yang lebih awal dari event terakhir (`ValidationException`).
- **Proteksi Status Terminal**: Pengiriman berstatus `DELIVERED` atau `CANCELLED` tidak menerima event pelacakan baru.
- **Pemetaan Transisi Kanonik & Milestone Maritim**:
  - `BOOKING` / `BOOKING_CONFIRMED`: `CREATED` -> `BOOKED`
  - `PICKUP` / `CARGO_RECEIVED` / `LOADING`: `BOOKED` -> `PICKED_UP`
  - `DEPARTURE` / `VESSEL_DEPARTED` / `IN_TRANSIT`: `PICKED_UP` -> `IN_TRANSIT`
  - `ARRIVAL` / `PORT_ARRIVAL` / `UNLOADING` / `CUSTOMS_INSPECTION` / `CARGO_RELEASED`: Jika `location_name` cocok dengan nama, kota, atau UN/LOCODE pelabuhan tujuan maka status menjadi `ARRIVED`; jika di pelabuhan transit tetap `IN_TRANSIT`.
  - `DELIVERY` / `DELIVERED`: `ARRIVED` -> `DELIVERED`
  - `INSPECTION`: Mempertahankan status saat ini.

### 3.2 `ShipmentDelayService`
Dipicu otomatis setiap kali `DEPARTURE` direkam:
- Menghitung selisih `expected_departure_at` terhadap `actual_departure` (menit).
- Menggeser `estimated_arrival_at` secara deterministik berdasarkan `expected_arrival_at + delayMinutes` (mencegah pergeseran berganda).
- Jika keterlambatan `>=` `AppSetting::getValue('departure_delay_threshold_minutes', config('cargotrace.departure_delay_threshold_minutes', 60))` dan belum ada exception `DEPARTURE_DELAY` berstatus `OPEN`, layanan membuat satu `ShipmentException` otomatis dan mengirim notifikasi bertipe `DEPARTURE_DELAY` ke pelanggan.

### 3.3 `AisService` & Provider (`app/Services/Ais/`)
Mengimplementasikan pola `AisProviderInterface` serta **Global AIS Vector Tile Integration**:
- **Driver tersedia** (`config/cargotrace.php`): `mock` (`MockAisProvider`), `openwaters` (`OpenWatersAisProvider`), atau `disabled` / driver belum dikonfigurasi (`UnconfiguredAisProvider`).
- **Peta AIS Global Open Waters (`MapLibre GL JS` + `resources/js/global-ais-map.js` + `maplibre-worker.js`)**: Mengonsumsi TileJSON & vector tiles `https://ais.openwaters.io/v1/vessels/tiles.json` via proxy backend (`OpenWatersAisProvider::fetchTileJson`, `fetchVectorTile`, `fetchNetworkStats`, `fetchSingleVesselSnapshot`), lengkap dengan filter 6 wilayah (`Global`, `Indonesia`, `Asia`, `Eropa`, `Amerika`, `Samudra Hindia & Afrika`), refresh 10 detik, inspektor telemetri klik kapal, serta toggle layer demo `MOCK` yang benar-benar terpisah.
- **Klasifikasi Kesegaran (`classifyFreshness` / `age_s`)**:
  - `<= 15 menit` (`900s`) -> `LIVE`
  - `<= 180 menit` (`10800s`) -> `DELAYED`
  - `<= 24 jam` (`86400s`) -> `STALE`
  - `> 24 jam` -> `OFFLINE` / `UNAVAILABLE`
- Isolasi data ketat: Posisi simulasi menyimpan `is_mock = true` (`source_provider = 'MOCK_AIS'`) dan tidak pernah menimpa `latestRealPosition()` (`is_mock = false`), tidak menggantikan layar AIS dunia ketika upstream gagal, ataupun mengubah status `Shipment` / `Voyage`. Snapshot nyata dari inspektur REST hanya disimpan ke `vessel_positions` apabila `mmsi` 9 digit cocok eksak dengan kapal terdaftar di database.

### 3.4 `ExternalWeatherService`
- Mengambil kondisi terkini dari `api.open-meteo.com/v1/forecast` serta metrik tinggi & periode gelombang dari `marine-api.open-meteo.com/v1/marine`.
- **Perbaikan keandalan cache (Audit Des 2026)**: Respons gagal (`upstream_unavailable`, `empty_payload`, `connection_failed`) tidak lagi di-cache selama 15 menit; hanya payload valid (`available === true`) yang disimpan ke cache beserta metadata `fetched_at` dan indikator `is_cached` (`Live API` vs `Data Cache`).

### 3.5 `MaritimeNewsService`
- Mengambil feed RSS/Atom dari gCaptain (`https://gcaptain.com/feed/`) dan The Maritime Executive (`https://maritime-executive.com/articles.rss`) memakai Laravel `Http` client + parsing XML aman (`LIBXML_NONET`).
- Melakukan deduplikasi menggunakan `url_hash` & `guid_hash` SHA-256, menautkan pelabuhan terkait (`port_id` & `port_tags`), dan menjaga artikel tersimpan saat feed sedang gagal/offline.
- Ketika artikel baru tersimpan dari sync, men-dispatch broadcast event `MaritimeNewsUpdated` ke channel `maritime.news`.

### 3.6 `ShipmentMapService`
- Menghasilkan payload koordinat rute untuk Leaflet berdasarkan relasi `originLocation`, `voyage->stops`, `destinationLocation`, dan `trackingEvents` berkoordinat.
- Tidak pernah mengarang koordinat palsu untuk event pelacakan tanpa koordinat (`coordinates_available = false`).

---

## 4. Perintah Artisan & Penjadwalan (`routes/console.php`)

| Command | Jadwal Otomatis | Fungsi |
| :--- | :--- | :--- |
| `php artisan maritime:news-sync [--force]` | Setiap 5 menit (`everyFiveMinutes()`) | Sinkronisasi RSS gCaptain & The Maritime Executive dengan deduplikasi |
| `php artisan ais:stream-worker` | Manual / Worker daemon | Koneksi TLS WebSocket & snapshot REST ke Open Waters AIS |
| `php artisan cargotrace:create-user` | Interaktif CLI | Membuat akun Administrator / Operator dengan validasi kata sandi min. 12 karakter |
| `php artisan cargotrace:reconcile-departure-delays --dry-run` | Audit manual | Mengaudit keterlambatan historis secara read-only tanpa mengubah database |

---

## 5. Perbaikan Teknis Terakhir (Audit Implementasi)

1. **Kepemilikan Pengiriman oleh Operator**: `ShipmentController::store` dan `ShipmentApiController::store` otomatis menetapkan `operator_id` ke pembuat apabila role pembuat adalah `operator`, sekaligus mewariskan `vessel_id` dari `Voyage` terkait jika dipilih.
2. **Sinkronisasi Jumlah Kontainer**: `ContainerController::update` menghitung ulang `container_count` pada pengiriman lama maupun pengiriman baru ketika kontainer dipindahkan antar-pengiriman.
3. **Pertahanan Berlapis & Audit Log API**: Penambahan pemeriksaan `isAdmin()` dan `can('delete', $shipment)` di level controller serta pencatatan `AuditLogService` pada `ContainerApiController`, `ManifestApiController`, `PortApiController`, `VoyageApiController`, dan `ResourceApiController`.
4. **Ketepatan Pesan Kosong Berita Pelabuhan**: `news-live-feed.blade.php` membedakan pesan ketika feed global kosong/offline dengan ketika belum ada artikel spesifik yang terhubung ke pelabuhan tertentu (`portId`).

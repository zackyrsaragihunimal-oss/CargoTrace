# Dokumentasi API & Integrasi Eksternal — CargoTrace Maritime

Dokumen ini mencakup seluruh endpoint REST API internal (`/api/*` berbasis **Laravel Sanctum**), kanal WebSocket **Laravel Reverb**, serta integrasi pihak ketiga (**Open-Meteo**, **RSS Maritim**, dan **Open Waters AIS**). Koleksi Postman siap pakai tersedia pada [docs/API_POSTMAN_COLLECTION.json](API_POSTMAN_COLLECTION.json).

---

## 1. Autentikasi & Pembatasan Akses API

- **Token Bearer / SPA Stateful**: Semua route terproteksi membutuhkan header `Authorization: Bearer <token>` atau sesi cookie Sanctum dengan header `Accept: application/json`.
- **Middleware Global API**: `api`, `SetLocaleMiddleware` (`locale` via `user->preferred_language` atau `Accept-Language`), `SecurityHeadersMiddleware`, `throttle:api`.
- **Rate Limiting Login**: Route `POST /api/login` dibatasi `throttle:api-login` (mengembalikan HTTP `429 Too Many Requests` bila melewati batas).

### Endpoint Autentikasi

| Metode | URI | Middleware | Fungsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | `throttle:5,1` | Pendaftaran akun pelanggan (`role` dipaksa `customer`) & menerbitkan token |
| `POST` | `/api/login` | `throttle:api-login` | Login email/password, validasi `is_active`, mengembalikan Bearer token |
| `POST` | `/api/logout` | `auth:sanctum,active` | Mencabut token akses aktif saat ini |
| `GET` | `/api/user` | `auth:sanctum,active` | Mengambil profil pengguna aktif yang sedang login |

---

## 2. Daftar Lengkap Endpoint Bisnis REST API

### A. Pengiriman, Pelacakan & Kendala
| Metode | URI | Akses Role | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/shipments` | `admin, operator, customer` | Daftar pengiriman terfilter (`search`, `status`, `per_page`), terisolasi `visibleTo($user)` |
| `POST` | `/api/shipments` | `admin, operator` | Buat pengiriman baru (otomatis menautkan `operator_id` bila dibuat operator dan `vessel_id` dari voyage) |
| `GET` | `/api/shipments/{shipment}` | `admin, operator, customer` | Detail lengkap pengiriman + peta + cuaca + AIS (dilindungi `ShipmentPolicy::view`) |
| `PUT\|PATCH` | `/api/shipments/{shipment}` | `admin` | Pembaruan data master pengiriman & audit log |
| `DELETE` | `/api/shipments/{shipment}` | `admin` | Hapus pengiriman (tertolak `422` bila sudah memiliki riwayat tracking atau exception; dilindungi `can('delete')`) |
| `POST` | `/api/shipments/{shipment}/assign-operator` | `admin` | Menugaskan operator aktif ke pengiriman |
| `GET` | `/api/shipments/{shipment}/tracking` | `admin, operator, customer` | Riwayat event pelacakan kronologis |
| `POST` | `/api/shipments/{shipment}/tracking` | `admin, operator` | Tambah milestone pelacakan (otomatis memperbarui status & deteksi keterlambatan) |
| `GET` | `/api/shipments/{shipment}/exceptions` | `admin, operator, customer` | Daftar kendala pada pengiriman |
| `POST` | `/api/shipments/{shipment}/exceptions` | `admin, operator` | Lapor kendala pengiriman baru |
| `PATCH` | `/api/exceptions/{exception}` | `admin, operator` | Perbarui status/resolusi kendala (`OPEN`, `IN_REVIEW`, `RESOLVED`) |

### B. Armada Kapal, Pelabuhan, Pelayaran, Kontainer & Manifes
| Metode | URI | Akses Role | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/vessels` & `/api/ships` | `auth:sanctum,active` | Daftar armada kapal aktif beserta posisi AIS terbaru |
| `GET` | `/api/vessels/{vessel}` | `auth:sanctum,active` | Detail spesifikasi kapal & status AIS |
| `POST` | `/api/vessels` & `/api/ships` | `admin` | Tambah unit kapal baru (+ audit log) |
| `PUT\|PATCH\|DELETE` | `/api/vessels/{vessel}` | `admin` | Ubah atau hapus kapal (+ guard relasi) |
| `GET\|POST` | `/api/vessels/{vessel}/position` | `auth:sanctum,active` (`POST` dicek policy/role) | Cek atau refresh posisi AIS kapal |
| `GET` | `/api/ports` | `auth:sanctum,active` | Daftar pelabuhan laut (`sea_ports_only`, `search`, `country_code`) |
| `POST` | `/api/ports` | `admin` | Tambah pelabuhan laut (+ audit log) |
| `GET` | `/api/ports/{port}` | `auth:sanctum,active` | Detail pelabuhan |
| `GET` | `/api/voyages` | `auth:sanctum,active` | Jadwal pelayaran & urutan pelabuhan singgah (`stops`) |
| `POST` | `/api/voyages` | `admin, operator` | Buat jadwal voyage baru (+ audit log) |
| `GET` | `/api/voyages/{voyage}` | `auth:sanctum,active` | Detail voyage |
| `GET` | `/api/containers` | `auth:sanctum,active` | Daftar kontainer terisolasi kepemilikan pengiriman |
| `POST` | `/api/containers` | `admin, operator` | Daftarkan kontainer & update `container_count` pengiriman (+ audit log) |
| `GET` | `/api/containers/{container}` | `auth:sanctum,active` | Detail kontainer (`ContainerPolicy::view`) |
| `GET` | `/api/manifests` | `auth:sanctum,active` | Daftar manifes & B/L terisolasi kepemilikan pengiriman |
| `POST` | `/api/manifests` | `admin, operator` | Buat manifes kargo baru (+ audit log) |
| `GET` | `/api/manifests/{manifest}` | `auth:sanctum,active` | Detail manifes (`ManifestPolicy::view`) |
| `GET` | `/api/carriers`, `GET` | `/api/locations` | `auth:sanctum,active` | Daftar carrier & lokasi master aktif |
| `POST` | `/api/carriers`, `POST` | `/api/locations` | `admin` | Tambah carrier / lokasi baru (+ guard `isAdmin()` & audit log) |

### C. Intelijen Maritim & Manajemen Pengguna
| Metode | URI | Akses Role | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/ais/overview` | `admin, operator` | Ringkasan status konektivitas AIS & koridor Indonesia |
| `GET` | `/api/weather/port` | `auth:sanctum,active` | Query cuaca pelabuhan (`port_id` atau `lat` & `lng`) dari Open-Meteo |
| `GET` | `/api/maritime-news` | `auth:sanctum,active` | Daftar artikel berita maritim tersimpan & status kesehatan feed |
| `GET\|POST\|PUT\|PATCH\|DELETE` | `/api/users` / `/api/users/{user}` | `admin` | CRUD pengguna lengkap (proteksi last-active-admin & self-deactivation) |

---

## 3. Integrasi Provider Eksternal & Kondisi Aktual

### 3.1 Cuaca Pelabuhan (`Open-Meteo`)
- **Endpoint**: `https://api.open-meteo.com/v1/forecast` & `https://marine-api.open-meteo.com/v1/marine`.
- **Verifikasi Nyata**: Saat pengujian browser langsung di server lokal XAMPP (07 Des 2026), Open-Meteo berhasil mengembalikan data cuaca dan gelombang laut secara langsung (`26.5°C`–`27.7°C`, angin `2.6`–`6.1 km/h`, tinggi gelombang `0.12 m`–`0.24 m`, kelembapan `85%`–`92%`). Kartu cuaca menampilkan secara jujur `Open-Meteo · Live API` pada tarikan pertama dan `Open-Meteo · Data Cache` selama masa cache 15 menit. Kegagalan sementara tidak di-cache agar pemulihan dapat langsung terjadi pada permintaan berikutnya.
- *Catatan keterbatasan lingkungan*: Satu skrip CLI terpisah dengan timeout manual mengalami cURL error 28 saat konektivitas keluar tertunda sesaat, sedangkan runtime web `ExternalWeatherService` berfungsi normal dengan fallback aman bila offline.

### 3.2 Berita Maritim (`gCaptain` & `The Maritime Executive`)
- **Sumber RSS**: `https://gcaptain.com/feed/` dan `https://maritime-executive.com/articles.rss`.
- **Verifikasi Nyata**: `php artisan maritime:news-sync --force` mengembalikan status `ACTIVE` dari kedua sumber dengan `69` artikel tersimpan di `maritime_news`.
- **Frekuensi Pembaruan**: Sinkronisasi berlangsung secara berkala setiap **5 menit** via `php artisan schedule:run` (`routes/console.php`), dan apabila terdapat artikel baru yang masuk, halaman web terbuka menerima pembaruan instan melalui broadcast event `MaritimeNewsUpdated` pada channel `maritime.news`.

### 3.3 AIS Vessel Position (`AisService`, Open Waters AIS & Global Vector Tiles)
- **Konfigurasi Armada Demo**: `.env` produksi dan lokal menggunakan `CARGOTRACE_AIS_DRIVER=mock` untuk 8 kapal demo internal (menampilkan lencana terpisah **`SIMULATED / MOCK AIS`** tanpa mengganti identitas kapal demo).
- **Peta AIS Kapal Nyata Dunia (`Open Waters Vector Tiles`)**: Halaman `/vessels` memuat peta **MapLibre GL JS** dengan layer vektor global dari `https://ais.openwaters.io/v1/vessels/tiles.json` yang diproksikan secara aman melalui backend Laravel (`User-Agent` kustom & cache sesuai batas 10 detik/300 detik provider):
  - `GET /vessels/ais-global/tilejson` & `/vessels/ais-global/tiles.json`: proxy TileJSON resmi Open Waters AIS.
  - `GET /vessels/ais-global/tiles/{z}/{x}/{y}`: proxy vector tile `.mvt` dengan cache `10` detik aman UTF-8.
  - `GET /vessels/ais-global/stats`: statistik jaringan global & jumlah stasiun aktif (`/v1/stats`, cache `30` detik).
  - `GET /vessels/ais-global/vessel/{mmsi}`: snapshot REST kapal nyata tervalidasi MMSI (`OPENWATERS_OK`) serta sinkronisasi posisi hanya jika MMSI 9-digit cocok persis (tidak pernah mencocokkan nama kapal).
  - Ketika upstream gagal (`503`), endpoint mengembalikan status `UNAVAILABLE` tanpa memalsukan kapal `MOCK` sebagai data nyata.
- **Provider Streaming (`OpenWatersWebSocketClient`)**: Adapter `OpenWatersAisProvider`, `OpenWatersWebSocketClient` (`wss://ais.openwaters.io/v1/stream`), dan `OpenWatersPayloadMapper` tersedia penuh untuk eksekusi CLI `php artisan ais:stream-worker`.

### 3.4 Modul Web Baru: `/reports` & `/settings`
- `GET /reports`, `GET /reports/export/csv`, `GET /reports/export/pdf` (`role:admin,operator,customer`): laporan pengiriman kargo laut terisolasi `Shipment::visibleTo($user)` beserta ekspor CSV UTF-8 BOM aman formula dan dokumen PDF `%PDF-1.4`.
- `GET /settings`, `PUT /settings/profile`, `PUT /settings/password` (`role:admin,operator,customer`), serta `PUT /settings/system` (`role:admin`): preferensi profil, bahasa antarmuka, rotasi kata sandi (mencabut token API aktif), dan pengaturan operasional `app_settings` (`departure_delay_threshold_minutes`, `maritime_news_limit`, `ais_corridor_note`).

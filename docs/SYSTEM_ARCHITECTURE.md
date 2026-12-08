# Arsitektur Sistem — CargoTrace Maritime

Dokumen ini memaparkan rancangan arsitektur sistem **CargoTrace Maritime** dari sisi alur permintaan HTTP/API, orkestrasi layanan domain, integrasi data eksternal, hingga mekanisme pembaruan waktu nyata (*WebSocket broadcasting*).

---

## 1. Gambaran Arsitektur Berlapis

```mermaid
flowchart TB
    subgraph Client ["Lapisan Klien (Browser & API Consumer)"]
        WEB["Browser Desktop / Mobile\nBlade + Tailwind v4 + Leaflet.js + Chart.js + Echo"]
        API_CLIENT["Klien REST API / Postman\nBearer Token / Sanctum Stateful"]
    end

    subgraph Edge ["Lapisan Keamanan & Routing"]
        MW["Middleware Pipeline\nSecurityHeaders -> Sanctum/Session -> Active -> Role -> Locale -> Throttle"]
    end

    subgraph App ["Lapisan Aplikasi Laravel 12"]
        CTRL["Web & API Controllers\nShipment, Vessel, Port, Voyage, Container, Manifest, Exception, News, Users"]
        POL["Policies (RBAC & IDOR)\nShipmentPolicy, ContainerPolicy, ManifestPolicy, UserPolicy, dll."]
        SVC["Domain Services\nTrackingService, DelayService, MapService, NotificationService, AuditLogService"]
        EXT["External Integration Services\nAisService, ExternalWeatherService, MaritimeNewsService"]
    end

    subgraph Async ["Proses Terjadwal & Realtime"]
        SCHED["Laravel Scheduler (5 menit)\nmaritime:news-sync"]
        WORKER["CLI Worker\nais:stream-worker (Open Waters WS)"]
        REVERB["Laravel Reverb WebSocket\nPrivate Channels"]
    end

    subgraph Data ["Penyimpanan & Provider Eksternal"]
        DB[("MariaDB\ncargotrace_db")]
        CACHE[("Database Cache &\nRate Limit Locks")]
        OM["Open-Meteo\nForecast & Marine API"]
        RSS["RSS Resmi\ngCaptain & Maritime Executive"]
        OW["Open Waters AIS\nREST & wss:// stream"]
    end

    WEB --> MW
    API_CLIENT --> MW
    MW --> CTRL
    CTRL --> POL
    CTRL --> SVC
    CTRL --> EXT
    SVC --> DB
    SVC --> REVERB
    SCHED --> EXT
    WORKER --> EXT
    EXT --> DB
    EXT --> CACHE
    EXT --> OM
    EXT --> RSS
    EXT --> OW
    EXT --> REVERB
    REVERB -.-> WEB
```

---

## 2. Alur Otentikasi, Otorisasi, dan Isolasi Data (RBAC + IDOR)

Setiap permintaan web terautentikasi dan endpoint `/api/*` melewati tiga lapis pertahanan:
1. **Middleware Lapis Route**:
   - `auth` / `auth:sanctum`: Memverifikasi sesi atau token personal.
   - `EnsureUserIsActive` (`active`): Memutus sesi / mencabut token aktif bila `is_active === false`.
   - `EnsureUserHasRole` (`role:...`): Memastikan peran (`admin`, `operator`, `customer`) sesuai matriks route.
2. **Policy & Query Scope Lapis Model**:
   - `Shipment::scopeVisibleTo($user)`: Mengembalikan semua baris untuk `admin`, hanya `operator_id = $user->id` untuk `operator`, hanya `customer_id = $user->id` untuk `customer`, serta kosong (`1 = 0`) bila akun tidak aktif.
   - Policy `ShipmentPolicy`, `ContainerPolicy`, `ManifestPolicy`, dan `ShipmentExceptionPolicy` memeriksa kepemilikan pada setiap detail (`show`), perubahan (`update`), pelacakan, hingga otorisasi channel WebSocket (`routes/channels.php`).
3. **Pertahanan Berlapis di Controller & Audit Log**:
   - Controller web maupun API memverifikasi izin kembali via `$user->can(...)` sebelum mutasi database dan merekam perubahan penting melalui `AuditLogService`.

---

## 3. Mesin Status Pelacakan & Deteksi Keterlambatan (`TrackingService` & `ShipmentDelayService`)

```mermaid
stateDiagram-v2
    [*] --> CREATED: Shipment Dibuat
    CREATED --> BOOKED: BOOKING / BOOKING_CONFIRMED
    BOOKED --> PICKED_UP: PICKUP / CARGO_RECEIVED / LOADING
    PICKED_UP --> IN_TRANSIT: DEPARTURE / VESSEL_DEPARTED
    IN_TRANSIT --> IN_TRANSIT: ARRIVAL / PORT_ARRIVAL (Pelabuhan Transit)
    IN_TRANSIT --> ARRIVED: ARRIVAL / PORT_ARRIVAL (Pelabuhan Tujuan)
    ARRIVED --> DELIVERED: DELIVERY / DELIVERED
    CREATED --> CANCELLED: Admin Cancel
    BOOKED --> CANCELLED: Admin Cancel
    PICKED_UP --> CANCELLED: Admin Cancel
    IN_TRANSIT --> CANCELLED: Admin Cancel
    INSPECTION --> INSPECTION: Mempertahankan status aktif
```

Aturan integritas yang dikunci oleh transaksi `DB::transaction` dan `lockForUpdate()`:
- Waktu event (`event_at`) harus berurutan menaik terhadap `TrackingEvent` sebelumnya.
- Pengiriman dengan status terminal (`DELIVERED` atau `CANCELLED`) menolak event pelacakan baru.
- Saat `DEPARTURE` melewati `expected_departure_at`:
  - `estimated_arrival_at` otomatis digeser berdasarkan `expected_arrival_at + delayMinutes`.
  - Apabila `delayMinutes >= 60` (konfigurasi `CARGOTRACE_DEPARTURE_DELAY_THRESHOLD_MINUTES`), satu `ShipmentException` (`DEPARTURE_DELAY`) dan notifikasi pelanggan dibuat tanpa duplikasi.

---

## 4. Arsitektur Kanal Real-Time (`Laravel Reverb`)

Channel privat terdaftar di `routes/channels.php` dan dipantau di frontend melalui `resources/js/echo.js`:

| Nama Channel | Syarat Otorisasi | Kegunaan |
| :--- | :--- | :--- |
| `App.Models.User.{id}` | Pengguna aktif dengan `id` identik | Push notifikasi pribadi (`NotificationCreated`) |
| `shipment.{shipmentId}` | Pengguna aktif yang lolos `ShipmentPolicy::view` | Pembaruan pelacakan/status pengiriman terkait |
| `admin.dashboard` | Pengguna aktif ber-role `admin` | Pembaruan metrik statistik dasbor admin (`AdminDashboardStatsUpdated`) |
| `maritime.news` | Setiap pengguna aktif terautentikasi (`admin`, `operator`, `customer`) | Pembaruan daftar artikel RSS baru tanpa refresh halaman (`MaritimeNewsUpdated`) |

Apabila proses Reverb tidak dijalankan (misalnya pada hosting hemat sumber daya dengan `BROADCAST_CONNECTION=log` dan `VITE_REVERB_APP_KEY=""`), Echo tidak melakukan koneksi WebSocket sehingga UI tetap bebas error konsol dan menampilkan label status berkala (`Sinkronisasi Berkala`).

---

## 5. Arsitektur Komponen Frontend & UI/UX

- **CSS Terstruktur (`resources/css/app.css`)**: Menggunakan variabel desain `--ct-*` bertema maritim korporat (*Deep Navy* `#142B45`/`#0D1E31`, *Emerald* `#287A57`/`#1D6245`, latar *Soft Neutral* `#F3F7F4`) yang dikompilasi melalui Vite 7 (`Tailwind CSS v4`).
- **Komponen Blade Reusable (`resources/views/components/`)**:
  - `layouts/app.blade.php` & navigasi konsisten untuk seluruh halaman Admin, Operator, dan Customer.
  - `components/maritime/`: `weather-card`, `ais-card`, `news-live-feed`, `jek-assistant`, `ship-route-animation`.
  - `components/ui/`: `page-header`, `status-badge`, `empty-state`, `flash-alerts`, `icon`.
- **Visualisasi Peta & Grafik**:
  - **Leaflet.js**: Menampilkan koordinat pelabuhan asal, singgah (`voyage_stops`), tujuan, jejak tracking berkoordinat nyata, serta penanda kapal AIS dengan pembedaan visual antara **AIS Simulasi (`Mock`)** dan **AIS Asli (`Live Feed`)**.
  - **Chart.js**: Grafik tren pengiriman 7 hari dan distribusi status pada dasbor.

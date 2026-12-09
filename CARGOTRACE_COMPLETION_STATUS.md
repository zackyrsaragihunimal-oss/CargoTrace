# CARGOTRACE_COMPLETION_STATUS

- **Proyek:** CargoTrace Maritime (`C:\xamp\htdocs\CargoTrace`)
- **Repositori / Branch:** `zackyrsaragihunimal-oss/CargoTrace` / `master`
- **URL Produksi:** https://cargotrace-production-a1f82639.up.railway.app
- **Pembaruan Terakhir:** 09 Desember 2026

---

## 1. Ringkasan Pekerjaan & Deployment Produksi

- **Basis Kode & Build Produksi**: Commit `600df25` telah dideploy melalui GitHub ke service Railway `CargoTrace` (project `lovely-passion`, environment `production`), menggunakan PHP `8.2.36` dan Vite `7.3.7` dengan HTTPS proxy detection, header `Set-Cookie` + security headers bersih, modul `/reports` (CSV/PDF), modul `/settings` + `app_settings`, peta Indonesia berpenanda pelabuhan meski shipment `0`, fallback chart kosong, foto & maskot JEK responsif di mobile/desktop, serta proteksi tanggal masa depan berita.
- **Backup Database Produksi Pra-Seeding**: Tersimpan aman di lokal pada `database/backups/railway_prod_pre_seed_20261208.sql` (`93.261` byte, mencakup struktur `CREATE TABLE`, `52` akun pengguna eksisting, dan `25` berita eksisting).
- **Sinkronisasi Database MySQL Railway (Idempoten & Tanpa Reset)**:
  - `29/29` migrasi berstatus `[Ran]` (termasuk `2026_12_08_001200_create_app_settings_table`).
  - Seeder terverifikasi dijalankan aman tanpa menghapus/mengganti password akun lama: `CarrierSeeder`, `LocationSeeder`, `MaritimeMasterSeeder`, `MaritimeDemoSeeder`, ditambah sinkronisasi `maritime:news-sync --force` dan `syncIndonesianCorridorsSnapshot`.

---

## 2. Perbandingan Data Produksi MySQL Railway (Sebelum vs Sesudah)

| Tabel / Entitas | Sebelum Sinkronisasi | Sesudah Sinkronisasi | Keterangan |
| :--- | :---: | :---: | :--- |
| **Pengguna (`users`)** | 52 | **102** | 52 akun asli (`admin1@gmail.com`, `operator1@gmail.com`, 50 customer) utuh + 50 pelanggan demo `@cargotrace-demo.test` |
| **Perusahaan Pelayaran (`carriers`)** | 0 | **5** | Master carrier maritim aktif |
| **Lokasi / Pelabuhan (`locations`)** | 0 | **25** (`21` pelabuhan laut) | Pelabuhan utama Indonesia & hub internasional |
| **Armada Kapal (`vessels`)** | 0 | **8** | Kapal kargo kontainer, feeder, bulk, Ro-Ro |
| **Jadwal Pelayaran (`voyages` / `voyage_stops`)** | 0 / 0 | **6 / 21** | Rute pelayaran aktif dan port calls |
| **Pengiriman (`shipments`)** | 0 | **55** | Tertaut ke `operator1@gmail.com` (`55` ditugaskan) dan pelanggan demo (`DATA DEMO`) |
| **Kontainer (`containers`)** | 0 | **82** | Beragam ukuran `20GP`/`40HC`/`40RF` |
| **Manifes & Item (`manifests` / `shipment_items`)** | 0 / 0 | **55 / 55** | B/L & status kepabeanan lengkap |
| **Event Pelacakan (`tracking_events`)** | 0 | **148** | Kronologi milestone berkoordinat pelabuhan |
| **Kendala (`shipment_exceptions`)** | 0 | **17** | Tertaut ke `operator1@gmail.com` |
| **Notifikasi (`notifications`)** | 0 | **15** | Notifikasi booking pengiriman |
| **Berita Maritim (`maritime_news`)** | 25 | **32** | 25 berita asli dipertahankan + 7 artikel terbaru dari sync (`ACTIVE`) |

---

## 3. Status Fitur, AIS, Cuaca & Verifikasi Browser

- **AIS Real-Time Global (`Open Waters Vector Tiles` + `MapLibre GL JS`)**:
  - Halaman `/vessels` mengintegrasikan peta **MapLibre GL JS** (`resources/js/global-ais-map.js` + `maplibre-worker.js`) ke endpoint vektor global resmi `https://ais.openwaters.io/v1/vessels/tiles.json` via proxy backend (`VesselController::globalTilesJson`, `globalVectorTile`, `globalStats`, `globalVesselSnapshot`) beserta filter wilayah (`Global`, `Indonesia`, `Asia`, `Eropa`, `Amerika`, `Samudra Hindia & Afrika`), refresh `10` detik, inspektur telemetri klik kapal (`MMSI`, koordinat, `SOG`, `COG`, status navigasi ITU, umur laporan & atribusi **Open Waters AIS**), serta toggle layer simulasi **`MOCK`** yang terpisah ketat tanpa pernah menggantikan data nyata saat gagal (`UNAVAILABLE` `503`).
  - Uji browser Chrome headless lokal mengonfirmasi pemuatan `LIVE TILE STREAM` tanpa error JS/HTTP: **49,767 kapal aktif global**, **7–14 kapal di perairan Indonesia/Selat Malaka**, klik kapal nyata Belanda **OLIVIER (`MMSI 244170184`, status `LIVE`)**, serta viewport mobile `390x844` merender **154 kapal** dengan `overflowX: 0`.
- **AIS Armada Demo (`AisService`)**:
  - Konfigurasi armada memakai driver default `mock` untuk 8 kapal demo internal (`vessel_positions_mock: 6`, real: `0`) berlabel jujur **`SIMULATED / MOCK AIS — Bukan Data Kapal Nyata`**, sementara sinkronisasi snapshot koridor `MOCK`/REST tidak pernah mencocokkan nama kapal saja atau menimpa kapal demo dengan MMSI palsu.
  - Probe REST gratis **OpenWaters** (`https://ais.openwaters.io/v1/vessels`) dari container Railway dan uji CLI juga terverifikasi **LIVE (`OPENWATERS_OK`)**.
- **Cuaca Pelabuhan (`Open-Meteo`)**: Terverifikasi **LIVE HTTP 200** dari container Railway pada pelabuhan `IDTPP` (`27.2°C`, angin `3.4 km/h`, gelombang `0.14 m`), `IDSUB` (`28.6°C`), `IDBLW` (`26.3°C`), dan `IDMAK` (`26.3°C`), serta tampil langsung di halaman detail pelabuhan (`Jebel Ali Port Dubai: 26.2°C, Live API`). Error upstream tidak di-cache.
- **Berita Maritim (`RSS`)**: Status feed `ACTIVE` (`gCaptain` & `The Maritime Executive`, `32` artikel di DB, `0` artikel bertanggal masa depan invalid).
- **Verifikasi Browser Live di URL Produksi (`Chrome Headless CDP`)**:
  - Guest Desktop & Mobile (`1440x900`, `390x844`, `360x780`) dan seluruh halaman terautentikasi (`Admin`, `Operator`, `Customer`: Dashboard, Charts Bar/Doughnut, Leaflet Indonesia Map, Armada Kapal, Pelabuhan & Cuaca, Voyage, Shipment, Container, Manifest, Berita Maritim, Ekspor CSV `200` + PDF `%PDF-1.4` `200`, Pengaturan, Manajemen Pengguna, switch bahasa `ID`/`EN`) teruji **lulus (`0` JS console errors, `0` HTTP >=400 errors, `overflowX <= 0`)**. Akun QA sementara telah dihapus kembali setelah pengujian.
- **Verifikasi Lokal (`php artisan test --no-ansi` & `npm run build`)**: `107 passed` (`1034 assertions`), Vite build sukses (`maplibre-gl` lazy chunk + worker), `git diff --check` bersih, Composer audit bersih.

---

## 4. Hal yang Belum Berjalan Otomatis / Catatan Produksi

1. **Daemon Scheduler & Queue Worker (`Laravel Reverb` / Cron 5-Menit)**: Railway hanya menjalankan satu web service PHP + satu service MySQL dengan `BROADCAST_CONNECTION=log` dan `QUEUE_CONNECTION=database`. Sinkronisasi berita berkala otomatis per 5 menit (`schedule:run`), worker queue, dan push WebSocket real-time (`Reverb`) membutuhkan container/cron worker terpisah apabila ingin berjalan otomatis di latar belakang tanpa memicu biaya/konfigurasi infrastruktur baru.
2. **Transponder AIS Kapal Armada Demo**: Kapal demo menggunakan MMSI sintetis dengan mode `MOCK AIS` agar tidak mengklaim data simulasi sebagai sinyal satelit kapal nyata; pengaitan kapal komersial dengan MMSI nyata dapat diaktifkan di `.env` (`CARGOTRACE_AIS_DRIVER=openwaters`) tanpa biaya layanan tambahan pada batas free-tier.
3. **Kredensial Pemilik Akun Produksi (`admin1@gmail.com` & `operator1@gmail.com`)**: Password akun lama sengaja tidak diubah; untuk `operator1@gmail.com`, render halaman `/dashboard` di container terkonfirmasi `HTTP 200` dengan `55` pengiriman & `17` kendala.

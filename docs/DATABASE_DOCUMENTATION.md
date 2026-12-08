# Dokumentasi Basis Data & Relasi — CargoTrace Maritime

Database produksi dan pengembangan lokal berjalan di **MariaDB `10.4.32`** pada skema **`cargotrace_db`** dengan total **25 tabel** (15 tabel domain logistik maritim/audit/notifikasi dan 10 tabel sistem Laravel), dikelola oleh **28 berkas migrasi** (`[Ran]`).

---

## 1. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id / operator_id / created_by"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ shipment_exceptions : "reported_by / assigned_to"
    users ||--o{ manifests : "created_by"
    users ||--o{ notifications : "user_id"
    users ||--o{ audit_logs : "user_id"

    carriers ||--o{ vessels : "carrier_id"
    carriers ||--o{ voyages : "carrier_id"
    carriers ||--o{ shipments : "carrier_id"

    locations ||--o{ voyages : "origin_port_id / destination_port_id"
    locations ||--o{ voyage_stops : "port_id"
    locations ||--o{ shipments : "origin_location_id / destination_location_id"
    locations ||--o{ tracking_events : "location_id"
    locations ||--o{ maritime_news : "port_id"

    vessels ||--o{ voyages : "vessel_id"
    vessels ||--o{ vessel_positions : "vessel_id"
    vessels ||--o{ shipments : "vessel_id"
    vessels ||--o{ tracking_events : "vessel_id"

    voyages ||--o{ voyage_stops : "voyage_id"
    voyages ||--o{ vessel_positions : "voyage_id"
    voyages ||--o{ shipments : "voyage_id"
    voyages ||--o{ containers : "voyage_id"
    voyages ||--o{ manifests : "voyage_id"
    voyages ||--o{ tracking_events : "voyage_id"

    shipments ||--o{ containers : "shipment_id"
    shipments ||--o{ manifests : "shipment_id"
    shipments ||--o{ shipment_items : "shipment_id"
    shipments ||--o{ tracking_events : "shipment_id"
    shipments ||--o{ shipment_exceptions : "shipment_id"
    shipments ||--o{ notifications : "shipment_id"

    containers ||--o{ shipment_items : "container_id"
    containers ||--o{ tracking_events : "container_id"
    manifests ||--o{ shipment_items : "manifest_id"
    tracking_events ||--o{ shipment_exceptions : "tracking_event_id"
```

---

## 2. Kamus Tabel Domain Maritim (Terverifikasi dari `INFORMATION_SCHEMA`)

| Tabel | Jumlah Baris Aktual | Kolom Kunci & Tipe | Foreign Key |
| :--- | :---: | :--- | :--- |
| `users` | `54` (`1` admin, `1` operator, `52` customer) | `id`, `name:varchar(255)`, `email:varchar(255)`, `phone:varchar(25)?`, `preferred_language:varchar(5)`, `role:varchar(20)`, `is_active:tinyint(1)`, `password:varchar(255)` | - |
| `carriers` | `5` | `id`, `code:varchar(30)`, `scac_code:varchar(12)?`, `name:varchar(150)`, `carrier_type:varchar(30)`, `contact_email`, `country`, `is_active` | - |
| `locations` | `25` (`21` pelabuhan laut aktif, `17` di Indonesia) | `id`, `code`, `unlocode:varchar(10)?`, `name`, `location_type`, `is_sea_port:tinyint(1)`, `port_category`, `berth_count`, `max_draft_meters`, `city`, `country`, `country_code`, `latitude:decimal(10,7)?`, `longitude:decimal(10,7)?`, `timezone`, `is_active` | - |
| `vessels` | `8` | `id`, `imo_number:varchar(20)`, `mmsi:varchar(20)?`, `call_sign`, `name:varchar(150)`, `vessel_type:varchar(50)`, `flag_country`, `flag_code:char(2)?`, `carrier_id`, `capacity_teu`, `deadweight_tonnage`, `service_speed_knots`, `operational_status`, `is_active` | `carrier_id -> carriers.id` |
| `voyages` | `6` | `id`, `voyage_number:varchar(50)`, `vessel_id`, `carrier_id`, `origin_port_id`, `destination_port_id`, `service_lane`, `scheduled_departure_at`, `scheduled_arrival_at`, `estimated_arrival_at`, `actual_departure_at`, `actual_arrival_at`, `status` | `vessel_id -> vessels.id`, `carrier_id -> carriers.id`, `origin_port_id -> locations.id`, `destination_port_id -> locations.id` |
| `voyage_stops` | `21` | `id`, `voyage_id`, `port_id`, `stop_order:smallint`, `stop_type:varchar(20)`, `scheduled_arrival_at`, `scheduled_departure_at`, `actual_arrival_at`, `actual_departure_at`, `status` | `voyage_id -> voyages.id`, `port_id -> locations.id` |
| `shipments` | `62` | `id`, `shipment_number:varchar(50)`, `booking_reference`, `bill_of_lading_number`, `customer_id`, `operator_id?`, `carrier_id`, `vessel_id?`, `voyage_id?`, `origin_location_id`, `destination_location_id`, `cargo_type`, `incoterms`, `shipping_mode`, `container_count`, `total_weight_kg`, `total_volume_m3`, `expected_departure_at`, `expected_arrival_at`, `estimated_arrival_at`, `actual_departure_at`, `actual_arrival_at`, `current_lat`, `current_lng`, `current_status` | `customer_id`, `operator_id`, `created_by`, `updated_by -> users.id`; `carrier_id -> carriers.id`; `vessel_id -> vessels.id`; `voyage_id -> voyages.id`; `origin_location_id`, `destination_location_id -> locations.id` |
| `containers` | `82` | `id`, `container_number:varchar(20)`, `shipment_id?`, `voyage_id?`, `size_type`, `seal_number`, `tare_weight_kg`, `max_payload_kg`, `cargo_weight_kg`, `volume_cbm`, `temperature_c`, `is_reefer`, `is_hazmat`, `status` | `shipment_id -> shipments.id`, `voyage_id -> voyages.id` |
| `manifests` | `55` | `id`, `manifest_number:varchar(60)`, `shipment_id`, `voyage_id?`, `bill_of_lading_number`, `shipper_name`, `consignee_name`, `notify_party`, `customs_status`, `total_packages`, `gross_weight_kg`, `total_volume_cbm`, `issued_at`, `created_by` | `shipment_id -> shipments.id`, `voyage_id -> voyages.id`, `created_by -> users.id` |
| `shipment_items` | `57` | `id`, `shipment_id`, `container_id?`, `manifest_id?`, `item_name`, `hs_code`, `description`, `quantity`, `package_type`, `unit_weight_kg`, `unit_volume_m3` | `shipment_id -> shipments.id`, `container_id -> containers.id`, `manifest_id -> manifests.id` |
| `tracking_events` | `165` | `id`, `shipment_id`, `voyage_id?`, `vessel_id?`, `container_id?`, `location_id?`, `created_by?`, `event_type`, `milestone_code`, `status`, `event_at`, `latitude`, `longitude`, `location_name`, `description` | `shipment_id -> shipments.id`, `voyage_id -> voyages.id`, `vessel_id -> vessels.id`, `container_id -> containers.id`, `location_id -> locations.id`, `created_by -> users.id` |
| `shipment_exceptions` | `19` (`3` open) | `id`, `shipment_id`, `tracking_event_id?`, `reported_by?`, `assigned_to?`, `exception_code`, `title`, `severity`, `status`, `detected_at`, `resolved_at`, `resolution_notes` | `shipment_id -> shipments.id`, `tracking_event_id -> tracking_events.id`, `reported_by`, `assigned_to -> users.id` |
| `vessel_positions` | `6` (`6` mock, `0` real) | `id`, `vessel_id`, `voyage_id?`, `latitude`, `longitude`, `speed_knots`, `course_deg`, `heading_deg`, `nav_status`, `source_provider`, `feed_status`, `is_mock`, `observed_at`, `fetched_at`, `raw_payload` | `vessel_id -> vessels.id`, `voyage_id -> voyages.id` |
| `maritime_news` | `69` | `id`, `source_name`, `source_url`, `article_url`, `url_hash:char(64)`, `guid`, `guid_hash`, `title`, `summary`, `image_url`, `category`, `raw_categories`, `port_id?`, `port_tags`, `published_at`, `fetched_at` | `port_id -> locations.id` |
| `notifications` | `18` | `id`, `user_id`, `shipment_id?`, `type`, `title`, `message`, `data`, `read_at` | `user_id -> users.id`, `shipment_id -> shipments.id` |
| `audit_logs` | `1+` | `id`, `user_id?`, `action`, `entity_type`, `entity_id?`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at` | `user_id -> users.id` |

### Tabel Infrastruktur Laravel (10 Tabel)
`cache` (`19`), `cache_locks` (`0`), `failed_jobs` (`0`), `jobs` (`0`), `job_batches` (`0`), `migrations` (`28`), `password_reset_tokens` (`0`), `personal_access_tokens` (`0`), `sessions` (`6`).

---

## 3. Audit Integritas Data & Catatan Penting

Hasil pemeriksaan integritas basis data mengonfirmasi:
- **0 orphan records** pada seluruh relasi foreign key (`shipments`, `containers`, `manifests`, `tracking_events`, `shipment_exceptions`, `voyage_stops`).
- **0 duplikasi** nomor kontainer, nomor manifes, ataupun hash URL berita maritim.
- **25/25 lokasi** memiliki koordinat lintang/bujur lengkap dan valid.
- **8/8 kapal** memiliki IMO dan MMSI lengkap.
- **Catatan Legacy Demo**: Sebanyak `7` baris pengiriman demo awal (`CT-DEMO-2026-001`..`005` dan `CT-GLOBAL-2026-005`..`006`) sengaja berelasi antar-pelabuhan laut dengan `vessel_id = null`, `voyage_id = null`, dan `bill_of_lading_number = null` untuk memverifikasi rendering UI ketika informasi kapal/voyage opsional belum ditautkan, sedangkan `55` pengiriman dari `MaritimeDemoSeeder` (`CT-MAR-2026-*`) tertaut lengkap dengan kapal, voyage, kontainer, dan manifes B/L.

---

## 4. Strategi Seeder & Keamanan Migrasi

- **`DatabaseSeeder`**: Hanya memanggil `CarrierSeeder`, `LocationSeeder`, dan `MaritimeMasterSeeder` agar penyiapan produksi bersih dari akun demo sintetis.
- **`MaritimeDemoSeeder`**: Bersifat idempoten (`firstOrCreate` / `updateOrCreate`), membuat `50+` pelanggan maritim, `8` kapal, `6` voyage bertitik transit, `55` pengiriman maritim, `82` kontainer, dan `55` manifes tanpa menghapus pengguna atau transaksi yang sudah ada.
- **Cadangan Pramodifikasi (`database/backups/`)**: Tersedia cadangan penuh `cargotrace_db_20261207_pre_final.sql` yang dikecualikan dari Git melalui `.gitignore`.

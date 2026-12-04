# CargoTrace Maritime — Technical Documentation

## 1. Layered System Architecture

CargoTrace Maritime enforces clear separation of concerns across routing, authorization, business logic services, and external providers:

```text
Browser (Blade + Tailwind CSS v4 + Leaflet.js + Chart.js) / REST API Client (Sanctum)
   |
   v
Middleware Pipeline (auth / auth:sanctum -> active -> role -> SetLocaleMiddleware -> throttle)
   |
   v
Policies & Controllers (ShipmentPolicy, VesselPolicy, VoyagePolicy, ContainerPolicy,
                        ManifestPolicy, ShipmentExceptionPolicy, UserPolicy)
   |
   v
Business Service Layer:
  - TrackingService (chronological milestones + status transition state machine)
  - ShipmentDelayService (deterministic ETA shift & DEPARTURE_DELAY exception creation)
  - AisService + AisProviderInterface (MockAisProvider / UnconfiguredAisProvider)
  - ExternalWeatherService (Open-Meteo Forecast + Marine Wave API + 15m Cache)
  - MaritimeNewsService (Safe XML/RSS parser + port relevance tagging + deduplication)
  - ShipmentMapService (Indonesian & global sea port corridor mapper, non-inventing)
  - NotificationService (Bilingual DB + Reverb broadcast) & AuditLogService
   |
   v
MariaDB / MySQL (Eloquent ORM)
```

---

## 2. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id"
    users ||--o{ shipments : "operator_id"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ shipment_exceptions : "assigned_to"
    users ||--o{ manifests : "created_by"
    users ||--o{ notifications : "user_id"
    users ||--o{ audit_logs : "user_id"

    carriers ||--o{ vessels : "carrier_id"
    carriers ||--o{ voyages : "carrier_id"
    carriers ||--o{ shipments : "carrier_id"

    locations ||--o{ voyages : "origin_port_id"
    locations ||--o{ voyages : "destination_port_id"
    locations ||--o{ voyage_stops : "port_id"
    locations ||--o{ shipments : "origin_location_id"
    locations ||--o{ shipments : "destination_location_id"
    locations ||--o{ maritime_news : "port_id"

    vessels ||--o{ voyages : "vessel_id"
    vessels ||--o{ shipments : "vessel_id"
    vessels ||--o{ vessel_positions : "vessel_id"

    voyages ||--o{ voyage_stops : "voyage_id"
    voyages ||--o{ shipments : "voyage_id"
    voyages ||--o{ containers : "voyage_id"
    voyages ||--o{ manifests : "voyage_id"

    shipments ||--o{ containers : "shipment_id"
    shipments ||--o{ manifests : "shipment_id"
    shipments ||--o{ shipment_items : "shipment_id"
    shipments ||--o{ tracking_events : "shipment_id"
    shipments ||--o{ shipment_exceptions : "shipment_id"
    shipments ||--o{ notifications : "shipment_id"

    containers ||--o{ shipment_items : "container_id"
    manifests ||--o{ shipment_items : "manifest_id"
```

---

## 3. Data Dictionary Summary

| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `users` | Accounts, roles, active guard | `id`, `name`, `email`, `phone`, `role`, `is_active`, `preferred_language` |
| `carriers` | Ocean shipping lines | `id`, `code`, `scac_code`, `name`, `carrier_type`, `country`, `is_active` |
| `locations` | Sea ports & logistics hubs | `id`, `code`, `unlocode`, `name`, `location_type`, `is_sea_port`, `port_category`, `berth_count`, `max_draft_meters`, `latitude`, `longitude`, `timezone` |
| `vessels` | Ocean vessels & specs | `id`, `imo_number`, `mmsi`, `call_sign`, `name`, `vessel_type`, `carrier_id`, `capacity_teu`, `deadweight_tonnage`, `service_speed_knots`, `operational_status` |
| `voyages` | Vessel sailing schedules | `id`, `voyage_number`, `vessel_id`, `carrier_id`, `origin_port_id`, `destination_port_id`, `service_lane`, `scheduled_departure_at`, `scheduled_arrival_at`, `estimated_arrival_at`, `status` |
| `voyage_stops` | Ordered origin/transit/destination port calls | `id`, `voyage_id`, `port_id`, `stop_order`, `stop_type`, `scheduled_arrival_at`, `scheduled_departure_at`, `status` |
| `shipments` | Maritime cargo bookings & shipments | `id`, `shipment_number`, `booking_reference`, `bill_of_lading_number`, `customer_id`, `operator_id`, `carrier_id`, `vessel_id`, `voyage_id`, `origin_location_id`, `destination_location_id`, `shipping_mode`, `incoterms`, `current_status` |
| `containers` | ISO cargo containers | `id`, `container_number`, `shipment_id`, `voyage_id`, `size_type`, `seal_number`, `cargo_weight_kg`, `volume_cbm`, `temperature_c`, `is_reefer`, `is_hazmat`, `status` |
| `manifests` | Ocean cargo manifests & B/L summaries | `id`, `manifest_number`, `shipment_id`, `voyage_id`, `bill_of_lading_number`, `shipper_name`, `consignee_name`, `customs_status`, `total_packages`, `gross_weight_kg`, `total_volume_cbm` |
| `shipment_items` | Detailed cargo line items | `id`, `shipment_id`, `container_id`, `manifest_id`, `item_name`, `hs_code`, `package_type`, `quantity`, `unit_weight_kg`, `unit_volume_m3` |
| `tracking_events` | Immutable chronological event log | `id`, `shipment_id`, `voyage_id`, `vessel_id`, `location_id`, `created_by`, `event_type`, `milestone_code`, `status`, `event_at`, `latitude`, `longitude` |
| `shipment_exceptions` | Port, weather, customs, and delay exceptions | `id`, `shipment_id`, `tracking_event_id`, `reported_by`, `assigned_to`, `exception_code`, `severity`, `status`, `detected_at`, `resolved_at`, `resolution_notes` |
| `vessel_positions` | Historical AIS snapshots & freshness classification | `id`, `vessel_id`, `voyage_id`, `latitude`, `longitude`, `speed_knots`, `course_deg`, `source_provider`, `feed_status`, `is_mock`, `observed_at`, `fetched_at` |
| `maritime_news` | Deduplicated official maritime news feed cache | `id`, `source_name`, `article_url`, `url_hash`, `title`, `summary`, `category`, `port_id`, `published_at`, `fetched_at` |
| `notifications` | Bilingual user alerts | `id`, `user_id`, `shipment_id`, `type`, `title`, `message`, `read_at` |
| `audit_logs` | Non-secret state transition & access audit trail | `id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address` |

---

## 4. Role Authorization Matrix

| Resource / Action | Admin | Operator | Customer |
| :--- | :--- | :--- | :--- |
| Shipments View | All | Assigned (`operator_id`) only | Own (`customer_id`) only |
| Shipments Create | Yes | Yes | Denied (403) |
| Shipments Edit / Cancel / Assign Operator | Yes | Denied (403) | Denied (403) |
| Tracking Milestone Create | Any Shipment | Assigned Shipments only | Denied (403) |
| Exceptions View & Update | All | Assigned exceptions/shipments only | View own shipment exceptions only |
| Vessels & Sea Ports CRUD | View & Full CRUD | View (+ AIS Refresh) | View Reference Catalog only |
| Voyages CRUD | Full CRUD | View, Create & Update | View Schedules only |
| Containers & Manifests | Full CRUD | Scoped to assigned shipments | View own shipments' containers/manifests only |
| User Management (`/admin/users`, `/api/users`) | Full CRUD (last-admin & self-lockout protected) | Denied (403) | Denied (403) |

---

## 5. Known Limitations & Architecture Notes

- **AIS Integration**: Without external commercial AIS API credentials (`CARGOTRACE_AIS_API_KEY`), `CARGOTRACE_AIS_DRIVER=mock` demonstrates deterministic corridor simulation explicitly marked `[DEMO/MOCK]`; switching `CARGOTRACE_AIS_DRIVER=aishub` without a key returns `UNAVAILABLE (AWAITING_API_KEY)` and never invents GPS points.
- **Email & Real-Time Channels**: Notifications persist to `notifications` unconditionally and dispatch over Laravel Reverb when `REVERB_APP_KEY` is configured. In standard shared hosting without persistent daemons, Echo disables WebSockets cleanly while in-app database notifications continue working.
- **Maritime News Availability**: Official RSS/Atom feeds require outbound HTTPS access from the host server. When offline or unreachable, CargoTrace displays a clean empty state without fabricated articles.

---

## 6. Third-Party Attribution

- **Laravel Framework, Sanctum, Reverb**: MIT License — https://laravel.com
- **Leaflet.js**: BSD-2-Clause License — https://leafletjs.com
- **OpenStreetMap**: Tile & geographic attribution © OpenStreetMap contributors (ODbL) — https://www.openstreetmap.org/copyright
- **Open-Meteo Forecast & Marine Weather API**: https://open-meteo.com
- **Chart.js**: MIT License — https://www.chartjs.org
- **Tailwind CSS**: MIT License — https://tailwindcss.com
- **JEK Mascot Asset Pack**: Custom CargoTrace UI illustration assets stored under `public/images/CargoTrace_JEK_Mascot_Pack/`.

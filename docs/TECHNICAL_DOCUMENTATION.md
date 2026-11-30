# CargoTrace Technical Documentation

## 1. System Architecture

CargoTrace separates HTTP handling from business rules using a layered Laravel architecture:

```text
Browser / API Client
   |
   v
Routes (routes/web.php, routes/api.php, routes/channels.php)
   |
   v
Middleware (auth / auth:sanctum, active, role, SetLocaleMiddleware)
   |
   v
Controllers (Web Controllers & Api\* Controllers)
   |
   v
Services (ShipmentDelayService, ShipmentMapService, NotificationService,
          AuditLogService, AdminDashboardStatsService, ExternalWeatherService)
   |
   v
Eloquent Models & Database (MariaDB / MySQL) + Laravel Reverb + External HTTP API
```

---

## 2. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ shipment_exceptions : "assigned_to"
    users ||--o{ notifications : "user_id"
    users ||--o{ audit_logs : "user_id"
    carriers ||--o{ shipments : "carrier_id"
    locations ||--o{ shipments : "origin_location_id"
    locations ||--o{ shipments : "destination_location_id"
    shipments ||--o{ shipment_items : "shipment_id"
    shipments ||--o{ tracking_events : "shipment_id"
    shipments ||--o{ shipment_exceptions : "shipment_id"
    shipments ||--o{ notifications : "shipment_id"
    tracking_events ||--o{ shipment_exceptions : "tracking_event_id"
```

---

## 3. Data Dictionary Summary

| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| `users` | Accounts & RBAC | `id`, `name`, `email`, `role` (`admin`/`operator`/`customer`), `is_active`, `preferred_language` |
| `carriers` | Logistics carriers | `id`, `code`, `name`, `contact_email`, `contact_phone`, `is_active` |
| `locations` | Indonesian hubs/ports/warehouses | `id`, `code`, `name`, `location_type`, `city`, `state_province`, `latitude`, `longitude` |
| `shipments` | Core shipment records | `id`, `shipment_number`, `customer_id`, `carrier_id`, `origin_location_id`, `destination_location_id`, `current_status`, `expected_departure_at`, `expected_arrival_at`, `estimated_arrival_at` |
| `shipment_items` | Cargo line items | `id`, `shipment_id`, `item_name`, `quantity`, `unit_weight_kg`, `unit_volume_m3` |
| `tracking_events` | Chronological tracking history | `id`, `shipment_id`, `created_by`, `event_type`, `status`, `event_at`, `location_name`, `latitude`, `longitude` |
| `shipment_exceptions` | Operational exceptions & resolution | `id`, `shipment_id`, `reported_by`, `assigned_to`, `exception_code`, `severity`, `status`, `detected_at`, `resolved_at`, `resolution_notes` |
| `notifications` | In-app & Reverb notifications | `id`, `user_id`, `shipment_id`, `type`, `title`, `message`, `data`, `read_at` |
| `audit_logs` | Immutable action audit trail | `id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address` |
| `personal_access_tokens` | Sanctum API tokens | `id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities` |

---

## 4. Known Limitations & Future Work

- **Event-Based Map Tracking**: Map markers reflect official tracking events and seeded hub coordinates rather than continuous hardware GPS telemetry.
- **Email Notifications**: Currently notifications are stored in-database and broadcast over Laravel Reverb WebSockets; SMTP mail dispatch can be added via Laravel Notifications channels.
- **Carrier/Location Web CRUD**: Carriers and Locations can be created via the REST API (`POST /api/carriers`, `POST /api/locations`) and seeded via `DatabaseSeeder`; dedicated admin web CRUD pages can be added as future work.

---

## 5. Third-Party Attribution

- **Laravel Framework, Sanctum, Reverb**: MIT License — https://laravel.com
- **Leaflet.js**: BSD-2-Clause License — https://leafletjs.com
- **OpenStreetMap**: Map tiles & data © OpenStreetMap contributors (ODbL) — https://www.openstreetmap.org/copyright
- **Open-Meteo**: Weather API — https://open-meteo.com
- **Tailwind CSS**: MIT License — https://tailwindcss.com

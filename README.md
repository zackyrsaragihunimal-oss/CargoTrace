# CargoTrace Maritime — Global Ocean Freight Visibility & Tracking Platform

**CargoTrace Maritime** is an enterprise-grade sea cargo shipment visibility, voyage scheduling, container & manifest tracking, and port intelligence platform built with **Laravel 12**, **MariaDB / MySQL**, **Laravel Sanctum**, **Laravel Reverb**, **Leaflet.js + OpenStreetMap**, **Chart.js**, and **Tailwind CSS v4**.

Focused specifically on **Indonesian archipelago (`Tol Laut` / Nusantara)** and **international maritime shipping lanes**, CargoTrace centralizes ocean bookings, vessel fleets, sea ports, voyage port calls, ISO containers, manifests / Bill of Lading documents, AIS telemetry status, marine weather context, official maritime news feeds, deterministic delay detection, and exception workflows.

---

## Core Platform Capabilities

- **Role-Based Access Control (RBAC & IDOR Protection)**:
  - **Administrator**: Full platform governance, User Management CRUD (with self-deactivation and last-active-admin protection), Vessel & Port master data management, shipment editing/cancellation, operator assignment, audit trails, and interactive Chart.js analytics.
  - **Logistics Operator**: Operational visibility restricted strictly to assigned shipments (`operator_id`) and assigned exceptions, chronological maritime tracking milestone recording, voyage/container/manifest management, and exception resolution.
  - **Customer**: Strictly isolated visibility of owned bookings/shipments, containers, manifests, interactive sea corridor map, port weather, and bilingual real-time notifications.
- **Maritime Domain Modules**:
  - **Vessels Fleet (`/vessels`)**: IMO number, MMSI, call sign, TEU capacity, DWT, service speed, operational status (`ACTIVE`, `AT_SEA`, `IN_PORT`, `MAINTENANCE`, `INACTIVE`), and AIS telemetry status.
  - **Sea Ports (`/ports`)**: Indonesian domestic hubs (Tanjung Priok, Tanjung Perak, Belawan, Tanjung Emas, Makassar, Bitung, Balikpapan, Batam, Banjarmasin, Benoa, Sorong, Jayapura) and international transshipment hubs (Singapore, Port Klang, Shanghai, Tokyo, Dubai, Rotterdam, Sydney, Los Angeles) with UN/LOCODE, berth counts, draft limits, marine weather, and port-tagged maritime news.
  - **Voyages & Sailing Schedules (`/voyages`)**: Multi-stop sailing routes (`ORIGIN`, ordered `TRANSIT` calls, `DESTINATION`), ETD/ETA/ATD/ATA schedules, and voyage status progression.
  - **Containers (`/containers`) & Manifests / B/L (`/manifests`)**: ISO container numbers (`20GP`/`40GP`/`40HC`/`20RF`/`40RF`), customs seals, weight/volume, reefer temperatures, hazmat flags, and customs clearance status (`DRAFT`, `SUBMITTED`, `CLEARED`, `HOLD`).
- **Unified Lifecycle & Deterministic Delay Rules**:
  - `TrackingService` enforces chronological timestamps, terminal-state protection (`DELIVERED`, `CANCELLED`), and sequential transitions supporting both canonical tracking events (`BOOKING`, `PICKUP`, `DEPARTURE`, `ARRIVAL`, `DELIVERY`, `INSPECTION`) and maritime milestones (`BOOKING_CONFIRMED`, `LOADING`, `VESSEL_DEPARTED`, `PORT_ARRIVAL`, `CUSTOMS_INSPECTION`, `DELIVERED`).
  - `ShipmentDelayService` recalculates `estimated_arrival_at` when departure trails `expected_departure_at` and creates a non-duplicated `DEPARTURE_DELAY` exception at the configurable `CARGOTRACE_DEPARTURE_DELAY_THRESHOLD_MINUTES` threshold (default `60`).
- **AIS Vessel Position Architecture (`AisService`)**:
  - Classifies position freshness honestly as `LIVE` (`<= 15m`), `DELAYED` (`<= 180m`), `STALE` (`<= 24h`), or `UNAVAILABLE`.
  - Uses `MockAisProvider` in demo/local mode (explicitly badged `[DEMO/MOCK]`) and returns `AWAITING_API_KEY` (`UNAVAILABLE`) when live external credentials are absent. Never fabricates live GPS or overrides official booking status.
- **Marine Port Weather & Official Maritime News**:
  - **Open-Meteo Forecast + Marine API** provides origin, transit, and destination port temperature, wind speed/direction, precipitation, and wave height with 15-minute caching and safe error fallback.
  - **Maritime News (`MaritimeNewsService`)** parses official maritime RSS/Atom feeds via Laravel HTTP Client (`LIBXML_NONET`), deduplicates via URL hash, tags matching sea ports, and shows a transparent empty state when offline.
- **Bilingual UI (Indonesian Default + Full English)** & **JEK Live Assistant**.

---

## Tech Stack

- **Backend**: PHP 8.2+, Laravel 12 (`v12.75.0+`), Laravel Sanctum, Laravel Reverb
- **Database**: MariaDB 10.4 / MySQL 8+ (SQLite `:memory:` for PHPUnit)
- **Frontend**: Blade Templates, Tailwind CSS v4, Vanilla JS, Vite 7, Leaflet.js + OpenStreetMap, Chart.js 4
- **Testing**: PHPUnit 11 (`php artisan test`)

---

## Local Setup

1. **Install dependencies**:
   ```bash
   composer install
   npm install
   ```
2. **Environment configuration**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configure `DB_*` credentials and optional `CARGOTRACE_AIS_DRIVER` / `CARGOTRACE_WEATHER_*` values in `.env`.
3. **Run migrations & core master data**:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
4. **(Optional) Populate synthetic maritime dataset (50+ customers & 55+ maritime bookings/shipments)**:
   ```bash
   php artisan db:seed --class=MaritimeDemoSeeder
   ```
   *Note: `MaritimeDemoSeeder` is strictly idempotent and preserves existing user accounts. Default demo accounts use `CARGOTRACE_DEMO_PASSWORD` (default `CargoTraceDemo#2026` if unset; never use demo accounts in production).*
5. **Create an Administrator or Operator interactively**:
   ```bash
   php artisan cargotrace:create-user
   ```
6. **Build frontend assets & serve locally**:
   ```bash
   npm run build
   php artisan serve
   ```

---

## Automated Testing

```bash
php artisan test
```

Test suites cover authentication rate limiting & active-user checks, RBAC & IDOR isolation across shipments/containers/manifests/users, last-active-admin guards, tracking status transitions & sea milestones, departure delay rules, AIS freshness & missing-key behavior, RSS parsing & weather error handling, Leaflet map non-fabrication of unmapped events, bilingual notifications, and 50+ seeder idempotency.

---

## Documentation & Production Deployment

- [Technical Documentation (Architecture, Mermaid ERD, Data Dictionary, Role Matrix, Attributions)](docs/TECHNICAL_DOCUMENTATION.md)
- [Production Hosting & Rollback Guide (cPanel & VPS)](docs/DEPLOYMENT_GUIDE.md)
- [Postman API Collection (v2.1)](docs/API_POSTMAN_COLLECTION.json)

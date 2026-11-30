# CargoTrace — Shipment Visibility & Tracking Platform

CargoTrace is a full-stack logistics shipment visibility and tracking platform built with **Laravel 12**, **MariaDB / MySQL**, **Laravel Reverb**, **Laravel Sanctum**, **Leaflet.js + OpenStreetMap**, and **Vite**.

It solves fragmented shipment monitoring by centralizing shipment lifecycles, chronological event tracking, deterministic departure delay & ETA recalculation, exception management, real-time notifications, bilingual support (Indonesian & English), and a REST API.

---

## Key Features

- **Role-Based Access Control (RBAC)**:
  - **Admin**: Platform-wide analytics dashboard with real-time Reverb updates, shipment & exception management, operator assignment, audit logs, and carrier/location API administration.
  - **Operator**: Create shipments, record chronological tracking events, report & resolve assigned exceptions, and monitor operational queues.
  - **Customer**: Isolated view of own shipments, Indonesia national route map, event timeline, exceptions, and real-time notifications.
- **Shipment Lifecycle & Tracking Business Rules**:
  - Enforced status transitions: `CREATED` -> `BOOKED` (`BOOKING`) -> `PICKED_UP` (`PICKUP`) -> `IN_TRANSIT` (`DEPARTURE` / transit `ARRIVAL`) -> `ARRIVED` (destination `ARRIVAL`) -> `DELIVERED` (`DELIVERY`), plus `INSPECTION` (preserves current status).
  - Chronological timestamp validation and terminal-state protection (`DELIVERED`, `CANCELLED`).
- **Deterministic ETA & Delay Detection**:
  - `ShipmentDelayService` compares actual `DEPARTURE` time against `expected_departure_at`, shifts `estimated_arrival_at`, and automatically opens a non-duplicated `DEPARTURE_DELAY` exception when delay meets the configurable threshold (`CARGOTRACE_DEPARTURE_DELAY_THRESHOLD_MINUTES`, default `60`).
- **Exception Management**:
  - Manual exception reporting (`LOW`, `MEDIUM`, `HIGH`, `CRITICAL`), admin operator assignment, status progression (`OPEN`, `IN_PROGRESS`, `RESOLVED`) with mandatory resolution notes, audit logging, and notifications.
- **Indonesia National Route Map & External Weather Context**:
  - Powered by **Leaflet.js + OpenStreetMap** using database origin/destination coordinates and official tracking events (explicitly event-based, not live GPS).
  - External weather context via **Open-Meteo API** using Laravel HTTP Client with timeout/error handling and caching (informational context only, not delay prediction).
- **JEK Live Assistant**:
  - Embedded on Admin, Operator, and Customer dashboards with role-adapted greetings, Indonesian/English support, quick Q&A chips, and Information Mode.
- **Bilingual Support (ID / EN)**:
  - Indonesian default with complete English translation across layouts, auth, dashboards, shipments, tracking, exceptions, notifications, validation, JEK, and map.
- **REST API (Laravel Sanctum)**:
  - Token-based authentication (`/api/register`, `/api/login`, `/api/logout`, `/api/user`) and full CRUD/tracking/resource/exception endpoints under `/api/*`.

---

## Tech Stack

- **Backend**: PHP 8.2+, Laravel 12, Laravel Sanctum, Laravel Reverb
- **Database**: MariaDB 10.4 / MySQL 8+ (SQLite `:memory:` for automated tests)
- **Frontend**: Blade, Tailwind CSS v4, Vanilla JS, Vite 7, Leaflet.js + OpenStreetMap
- **Testing**: PHPUnit 11 (`php artisan test`)

---

## Local Setup

1. **Clone & install dependencies**:
   ```bash
   composer install
   npm install
   ```
2. **Environment configuration**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configure `DB_*` and optional `CARGOTRACE_DEPARTURE_DELAY_THRESHOLD_MINUTES` / `CARGOTRACE_WEATHER_API_URL` in `.env`.
3. **Database migrations & seeders**:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
   To create an Admin or Operator account securely via CLI:
   ```bash
   php artisan cargotrace:create-user
   ```
4. **Build frontend assets & run servers**:
   ```bash
   npm run build
   php artisan serve
   php artisan reverb:start
   ```

---

## Running Automated Tests

```bash
php artisan test
```

The test suite covers authentication security, RBAC authorization, shipment creation & filtering, chronological tracking & status transitions, departure delay & ETA rules, exception management, bilingual notifications & broadcasting, external weather fallback, and REST API endpoints.

---

## Technical Documentation & API

- [Technical Documentation (ERD, Architecture, Attribution)](docs/TECHNICAL_DOCUMENTATION.md)
- [Postman Collection (v2.1)](docs/API_POSTMAN_COLLECTION.json)

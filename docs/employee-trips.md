# Employee Trips

This module is independent of orders, customers, payroll and attendance. It references existing employee user IDs but does not update those records. Its migrations create only module tables: `employee_trips`, `employee_trip_logs`, `employee_trip_photos`, `employee_trip_options`, `employee_trip_visits`, and `employee_trip_reviews`. The second migration adds catalog and review columns only to `employee_trips`. Routes are registered by `TripServiceProvider`.

## Installation and access

Run only this module's migration and additive permission seeder:

```sh
php artisan migrate --path=database/migrations/trips --force
php artisan db:seed --class=TripPermissionsSeeder --force
```

Assign `trips-use` to employees who should track their own trips. Assign both `trips-use` and `trips-view-team` to reviewers. Team reviewers retain the existing LOB membership boundaries; global reviewers can see all trips. Reviewers cannot write another employee's trip. Super Admin retains its existing permission bypass. Reviewers also need `trips-approve` to make decisions. Catalog administrators need `trips-manage-settings`. No existing roles are automatically expanded.

Open `/admin/trips` (Employee Trips in the sidebar). The paginated register supports employee/purpose/customer/vehicle text search, trip status, approval status, and date filters. Click a row or View trip to open the map, evidence, visits and review history below the register. Manage purpose and vehicle-type catalogs at `/admin/trips/settings`; create, edit, deactivate, archive and restore entries there. Car, Bike, Public transport, Other and standard purposes are seeded by the additive migration. Set these environment values, then refresh the configuration cache using your normal deployment process:

```dotenv
TRIPS_GOOGLE_MAPS_KEY=
TRIPS_GOOGLE_MAP_ID=
```

Enable Maps JavaScript API and billing in your Google Cloud project. Use a browser key restricted to your actual HTTP referrers and Maps JavaScript API. Set your own production map ID (the code defaults to Google's DEMO_MAP_ID for development). The browser key is intentionally delivered to the browser. Do not use a server credential here. Map logging and distance computation do not depend on Google availability. No Roads/Routes/Places API calls or charges are introduced by this module.

## Mobile API

Reuse the existing login/two-factor API and Sanctum bearer token. Send `Authorization: Bearer <token>`, `Accept: application/json`, `Content-Type: application/json`, and `X-App-Source: mobile`. For image uploads use multipart, omitting the JSON content type. All routes require an active authorized employee. No request accepts another employee's ID for creation.

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/trips?status=active&user_id=123&from=2026-12-01&to=2026-12-31&page=1` | Authorized trip history, 30/page; filters optional |
| POST | `/api/trips` | Start or retry a trip |
| GET | `/api/trips/{trip}` | Trip, photos, duration, GPS/odometer distance, route segments, latest telemetry |
| POST | `/api/trips/{trip}/end` | Close trip |
| POST | `/api/trips/{trip}/logs` | Upload 1–500 timestamped readings atomically |
| GET | `/api/trips/{trip}/logs?page=1` | Full recorded logs, 200/page, timestamp order |
| POST | `/api/trips/{trip}/photos` | Private photo upload |
| GET | `/api/trips/{trip}/photos/{photo}` | Authorized photo bytes |

Browser workspace uses the same controller through `/admin/trip-data` with session authentication and CSRF protection. API requests have the application's existing API limiter plus this module's 120 requests/minute limiter. Handle HTTP 429 and Retry-After; batch GPS readings instead of one HTTP request per fix.

### Start

Starting a trip requires `multipart/form-data` with a required `start_odometer_km` (nonnegative, up to two decimal places) and `photo` (JPEG/PNG/WebP, maximum 10 MB), alongside the fields below. Send `customer_ids[]` for selected customers. The start photo is saved with the new trip atomically; a failed photo write does not leave an active trip. Reuse the same `client_id` on retries. Do not send the start request as JSON.

```json
{
  "client_id": "3263c420-d3ee-4cdc-b4f3-a1d7852956ab",
  "started_at": "2026-12-07T08:00:00Z",
  "start_odometer_km": 12500.5,
  "purpose": "Customer visits",
  "notes": "Vehicle AB12CD3456"
}
```

Persist this client UUID and payload before sending. The response is `{"data": {...}}`; preserve `data.id`. Repeating the same client UUID returns the same trip. Only one trip can be active for an employee, enforced by a unique database key plus transactional employee lock. Use ISO 8601 with explicit timezone. Server timestamps are normalized to the configured application timezone and serialized as UTC. Odometer readings are optional manual entries in km; photo uploads do not overwrite them and OCR is not performed.

### Offline batch / telemetry

```json
{
  "logs": [
    {
      "client_id": "49d05574-2d44-457d-86f9-66f958212f72",
      "recorded_at": "2026-12-07T08:01:00Z",
      "event": "location",
      "latitude": 19.076,
      "longitude": 72.8777,
      "accuracy_m": 12,
      "speed_mps": 4,
      "heading": 90,
      "altitude_m": 18,
      "battery_percent": 76,
      "is_charging": false,
      "is_online": false,
      "gps_enabled": true,
      "is_mock_location": false,
      "network_type": "none",
      "device_id": "app-install-uuid",
      "metadata": {"app_version": "1.0", "os": "Android", "location_permission": "always"}
    }
  ]
}
```

Response: `{"accepted":1,"duplicates":0}`. One client UUID per original reading; reuse it on retries. Accepted logs are immutable, even if a retry submits different values for the UUID. Whole batches fail with HTTP 422 on invalid readings; split/correct the rejected batch. Unknown fields are rejected. Supported events: `location`, `battery`, `connectivity`, `gps`, `heartbeat`, `pause`, `resume`. Non-location events may omit coordinates. Location events require latitude and longitude. Supported network values: `wifi`, `cellular`, `ethernet`, `none`, `unknown`. Unknown telemetry should be null or omitted, never fabricated.

The native app must implement location collection, background location permission/foreground service as appropriate, battery/connectivity observers, a durable local queue, and retry/backoff after reconnecting. Record `is_online` at capture time, not upload time; the server separately records `received_at`. Queue events while offline and flush in chronological batches when possible (server also handles out-of-order arrival). The server cannot collect battery or GPS while the device is offline or an app is killed. This repository provides the backend/browser workspace, not a native tracking service. Browser tracking requires geolocation permission and a secure context (HTTPS or localhost), works only while the page remains open, and reports failed uploads rather than promising offline persistence.

### End

```json
{"ended_at":"2026-12-07T10:00:00Z","end_odometer_km":12542.75}
```

End time must follow start and all accepted readings. End odometer cannot be less than start. Retry the same end timestamp and reading after a network failure; it is idempotent. Changed closing values are rejected after completion. Delayed offline readings are still accepted after completion only if captured within the trip's start/end window and it has not been submitted or approved. Start/end timestamps cannot be in the future. A device's clock should be synchronized before collection.

### Photos

Send multipart fields `photo` (JPEG/PNG/WebP, maximum 10 MB), `kind` (`start`, `end`, `trip`), optional `odometer_km`, `captured_at`, and `caption`. Store photos on the private local disk and retrieve via the authorized endpoint. They are not public storage URLs. The starting odometer photo must be included in the start request. Additional photos and end photos use this separate endpoint; retry those separately and avoid duplicate uploads in the app. Photo readings are evidence metadata only. There is no delete/update endpoint for accepted evidence.

## Distance and map interpretation

GPS distance is a Haversine sum across usable fixes ordered by capture time, not upload order. It is separate from the manually entered odometer difference. Usable fixes need an accuracy value at or below 100 m and must not be flagged as mock. Gaps over 10 minutes, nonpositive time deltas, speeds over 200 km/h, pause/resume, and GPS-disabled events split paths. Battery/connectivity events without coordinates do not split them. Bad fixes remain available in the raw log timeline. Limits are in `config/trips.php`. No missing segments are estimated and GPS can undercount; these are not reimbursement/payroll calculations. Client-reported telemetry is not proof against device tampering.

Map shows recorded polyline segments, start/latest markers, satellite/terrain controls and fullscreen. Downloaded GeoJSON preserves separate segments instead of drawing across gaps. Timeline shows all device events, with paginated loading. Google Maps is loaded only when a trip is selected. No data is sent to a routing/snapping service. Future options such as road snapping, planned-route comparisons, geofences or reimbursement approvals should be separate additions with explicit configuration and tests.

## Verification / removal

`METIS_TEST_MYSQL_SOCKET=/path/to/disposable/mysql.sock php tests/regression/trips.php` creates and destroys a unique disposable schema via the existing regression bootstrap. It must never point at production.

For removal, back up/export trip evidence first, remove the provider and sidebar entry, and roll back the dedicated migration path using the appropriate migration batch/step for your deployment. Rollback deletes trip data; existing employee and business tables are not dropped. The separately seeded permissions are intentionally not deleted automatically.


## Catalogs, customers and completed-trip approvals

New mobile starts can send `purpose_id`, `vehicle_type_id`, optional `vehicle_registration`, and `customer_ids` (up to 100 distinct IDs) along with the existing start payload. The browser requires a purpose and vehicle type. Legacy mobile starts without these IDs continue to work. IDs must refer to active options of the correct kind; archived and inactive options cannot be selected. Purpose and vehicle labels are snapshotted on the trip, and customer/business labels on visit records, so later renaming or archiving does not rewrite history.

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/trips/options` | Active trip purposes and vehicle types; also `can_select_customers` |
| GET | `/api/trips/options?include_inactive=1` | Catalog admin can include inactive entries |
| POST | `/api/trips/options` | Create `{kind: "purpose" or "vehicle", name, description?, is_active?, sort_order?}` |
| PATCH | `/api/trips/options/{option}` | Update catalog entry; kind cannot change |
| DELETE | `/api/trips/options/{option}` | Recoverable archive (existing trip snapshots retained) |
| GET | `/api/trips/options/archived` | Catalog admin's archived entries |
| POST | `/api/trips/options/{option}/restore` | Restore archived entry |
| GET | `/api/trips/customers?search=Acme&type=business&page=1` | Customer/business picker; optional `type=individual`; 25/page |
| PATCH | `/api/trips/{trip}/visits/{visit}` | Owner sets `{status: "planned", "visited" or "skipped", notes?}` |
| POST | `/api/trips/{trip}/submit` | Owner submits completed trip with optional `note` |
| POST | `/api/trips/{trip}/review` | Reviewer sends `{decision: "approved" or "rejected", approval_version: 1, note?}` |

The customer picker reads existing active customer parties, including businesses via `company_name`. It respects existing ownership and LOB/state boundaries and excludes deleted customers and suppliers. It requires existing customer access (`customer-view`, `orders.create`, or `view_all_customer`); `trips-use` alone does not expose customer records. No customer/order record is updated by linking a visit or recording its outcome.

Approval workflow: completed draft → pending → approved or rejected. Only the owner can submit a completed draft/rejected trip. Pending and approved evidence (location logs, photos, visit outcomes) is locked. Rejection unlocks it for correction and resubmission. Employees must flush offline telemetry and upload photos before submitting. Rejections require a reason. Reviewers need `trips-use`, `trips-view-team`, and `trips-approve`, must be allowed to see the trip, and cannot review their own trips (including Super Admin). Every submission/decision has an immutable actor, timestamp and note. Resubmission increments `approval_version`; reviewers must send the current version returned in trip data, preventing a stale decision from applying to a new submission. No payment, attendance, payroll, reimbursement or order workflow is triggered.

Trip index includes `visits`, `reviewer`, `approval_status`, `approval_version`, purpose/vehicle snapshots and counts. Additional index filters are `search` and `approval_status=draft|pending|approved|rejected`. Detail includes all visits and `reviews.actor`. Visit `visited_at` is recorded when the employee marks it visited; it is an employee-reported outcome, not verified geofence attendance.

Expanded tests: `php tests/regression/trips_catalog.php` using the same disposable-database bootstrap as the original suite. Both suites can run independently; `METIS_EXISTING_TEST_DB` is only for an explicitly prepared disposable schema matching the bootstrap's validation.

## Catalog directory controls

Both purpose and vehicle directories use the Users index patterns: overview counts, debounced search, status/deleted filter, created-date presets/custom range, sortable name/order/status/date columns, page sizes (10/15/20/25/50), numbered pagination, page selection, bulk actions, row action menus, detail views, and CSV import/export. Overview counts use search/date filters across all statuses. Export uses selected rows when present, otherwise every filtered row across pages. CSV output escapes spreadsheet formula prefixes.

Catalog managers can create/edit entries, activate/deactivate, delete recoverably, restore, import and export. `trips-permanent-delete` is a separate permission for permanent deletion of already deleted entries. Entries referenced by any trip cannot be permanently deleted; keep them archived to retain history.

- `POST /api/trips/options/bulk`: `{kind: "purpose"|"vehicle", action: "activate"|"deactivate"|"delete"|"restore"|"force-delete", ids: [1,2]}`. Up to 500 distinct IDs. Every selected ID must belong to the requested catalog; mixed invalid states or protected references reject the whole batch.
- `POST /api/trips/options/import`: `{kind: "purpose"|"vehicle", rows: [{name, description?, sort_order, is_active}]}`. Maximum 500 rows; new names only (including archived names). Import validates and saves atomically. Browser CSV template uses `name,description,sort_order,is_active`, previews names/count and accepts UTF-8 CSV up to 2 MB.

Run the additive `TripPermissionsSeeder` to register the permanent-delete permission. No existing role receives it automatically; Super Admin keeps its existing permission bypass. No schema changes are required for directory controls. Directory-specific regressions are in `tests/regression/trips_directory.php`, using the disposable database bootstrap.

## Google Maps Settings page

Authorized administrators can open `/admin/trips/maps-settings` from the **Google Maps Settings** sidebar entry. The dedicated `trips-manage-maps` permission controls the page, status/update API and saved-map preview. It manages the shared browser-map configuration for all employee trips; catalog-management permission alone does not grant access. Existing roles are not automatically expanded.

The module migration adds only `employee_trip_map_settings`. Custom browser keys are encrypted using Laravel's configured application encryption key and excluded from model serialization. Retain `APP_KEY` (or configure Laravel's previous encryption keys when rotating it); unreadable keys fail closed and can be replaced from the page. Status/save responses and the settings form expose only a masked suffix. The browser key is necessarily delivered to authorized trip-map pages and the authorized preview so Google Maps JavaScript can load; it must be a website/API-restricted browser key, not a server credential.

Controls: enable/disable the map display, keep or replace a key, use `TRIPS_GOOGLE_MAPS_KEY` from the environment, explicitly clear the key, and edit the map ID. Clearing a key does not silently enable an environment key. A blank map ID falls back to `TRIPS_GOOGLE_MAP_ID` or DEMO_MAP_ID. With no saved settings, existing environment behavior is retained. Disabling maps does not change GPS logging, distance calculations, visits or approvals.

- `GET /api/trips/maps-settings`: masked configuration status and version.
- `PUT /api/trips/maps-settings`: `{version, enabled, key_action: "keep"|"replace"|"environment"|"clear", browser_key?, map_id?}`. `browser_key` is required only for replacement. Saving uses a version check; stale edits return HTTP 409, requiring reload before retrying. Validation errors return JSON without flashing credential input to session storage.
- Browser sessions use the equivalent `/admin/trip-data/maps-settings` endpoints with CSRF protection. The settings page and configuration-bearing responses use `private, no-store` caching.
- The saved-map preview is `/admin/trips/maps-settings/preview`; Google is contacted only when the admin opens the preview. Saving validates local configuration only, not Google billing, API activation, referrer restrictions or map-ID validity.

Run the additive Trips migration and `TripPermissionsSeeder`. Grant `trips-manage-maps` only to intended configuration administrators. Changes apply on the next Trips page load; no `.env` edits or asset rebuild are needed. Do not paste real API credentials into issue descriptions or regression fixtures. Regression tests: `tests/regression/trip_maps.php` uses synthetic keys in a disposable schema and makes no Google API calls.

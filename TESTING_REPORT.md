# Testing Report

## Cloudflare Quick Tunnel release verification (2026-12-21)

- `docker compose config --quiet` passed.
- Vite production build passed in the frontend container.
- Geospatial Node tests passed: 2 tests.
- Isolated Laravel PHPUnit suite passed: 10 tests, 58 assertions.
- Local dashboard returned HTTP 200 with `APP_ENV=production` and
  `APP_DEBUG=false`.
- MySQL and FastAPI reported healthy; FastAPI private `/health` returned
  `{"status":"ok","model_loaded":true}`.
- The recreated Compose stack no longer published a FastAPI host port.
- A Cloudflare account-less Quick Tunnel was created and reached HTTP 200 at
  `https://carnival-finder-geological-pics.trycloudflare.com`.
- Generated Laravel links and Vite asset URLs used the public HTTPS tunnel host
  and did not use `localhost:5173`.
- The tunnel was stopped after verification. The URL is temporary and will
  change when the tunnel is restarted.

## Performed checks
- Laravel PHPUnit suite: 10 tests passed, 58 assertions passed using the
  documented in-memory SQLite override.
- Python package and FastAPI startup.
- FastAPI `/health`.
- FastAPI `/model-info`.
- FastAPI `/predict` with route `12H`.
- Laravel migration.
- Laravel dashboard, prediction, SUS, and route pages.
- Laravel POST prediction and prediction-history storage.
- SUS POST submission and score `50` for neutral answers.
- Protected SUS results dashboard after admin login.
- Dashboard total was checked against the observed-hour population: 182,520
  recorded transactions across 93,212 observed groups, separately from 11,194
  model-ready rows.
- Route-directory feature test covered name search, date bounds, source
  provenance, unverified metadata, observed stop records, and unavailable-mode
  messaging.
- Journey-planner feature test covered the explicit demo warning, historical
  quantile context, and absence of writes to the predictions table.
- Smart Nearby Transit feature tests cover page/privacy copy, source-coordinate
  stop JSON and verified-mode gating, plus route/hour FastAPI inputs without
  latitude/longitude.
- Browser Haversine tests: 2 passed (known-distance range, radius filtering,
  nearest-first sorting, and input immutability).

## Synthetic-data cleanup
All temporary prediction and SUS records used for testing were deleted after verification.

## Docker verification
- `docker compose config --quiet` passed.
- Earlier `docker compose build` succeeded for Laravel, FastAPI, and Vite
  images; the Laravel image was rebuilt with the route-reference files and
  latest dashboard code.
- `docker compose up -d` started all five services; MySQL, FastAPI, and PHP-FPM
  reported healthy.
- MySQL connection, pending migrations, and persistence across a Laravel
  restart were verified.
- Laravel homepage, prediction, route analytics, historical data, and SUS
  pages returned HTTP 200 after PHPUnit was isolated from the Compose MySQL
  environment.
- A Laravel-submitted prediction reached FastAPI, returned the model output,
  and was stored in MySQL; the temporary record was removed afterward.
- `/health`, `/model-info`, and a real `/predict` request returned successfully.
- The built Vite manifest and compiled Tailwind stylesheet were served; browser
  computed styles were applied and the HMR WebSocket connected at
  `ws://localhost:5173`.

## Dashboard revision verification

- The new route metadata migration applied without resetting existing tables.
  Startup seeding imported 221 source-labelled route IDs and 17,494 aggregated
  observed tap-in/tap-out stop records. Reference rows and existing prediction
  and SUS table counts were unchanged after a Laravel restart.
- The dashboard, filtered route detail, demo planner, historical table,
  prediction form, and SUS form returned HTTP 200. Route detail/search and
  the planner's historical context were checked in the browser.
- Chart.js loaded both dashboard canvases, and selecting a top-route chart bar
  navigated to that route's detail page.
- Dashboard and route analytics were checked at a 390px mobile viewport; the
  charts resized and the document had no horizontal overflow.
- `http://localhost:5173/@vite/client` and the Tailwind CSS development asset
  both returned HTTP 200.
- FastAPI `/health` returned `model_loaded: true`. A real `/predict` request
  for route `12H`, 2023-04-15 at 07:00, returned 2.26 estimated tap-in
  transactions/hour. The prediction model and Laravel prediction flow were
  not changed by this revision.

## Smart Nearby Transit verification

- Applied the additive stop-coordinate migration and reran the idempotent
  route-reference seeder; it reported 221 routes and 17,494 aggregated stop
  records, including 5,839 unique route-associated stop IDs with source
  coordinates. No database wipe or destructive migration was run.
- Vite production asset build completed with the pinned Leaflet dependency;
  the page-specific Leaflet CSS/JS entry and image assets appear in the
  generated manifest.
- `docker compose build frontend laravel_app` completed successfully, followed
  by `docker compose up -d` without resetting named volumes. The Laravel,
  MySQL, and FastAPI health checks passed after startup; `/`, `/predict`,
  `/smart-nearby-transit`, and the Vite HMR client returned HTTP 200.
- The feature page and JSON stop endpoint returned successfully. The browser
  loaded 5,839 source-coordinate stops and, in demo mode at the Harapan Indah
  source stop, found 16 stops within 1 km. Nearby distances were sorted (0 m,
  42 m, 386 m, ...), and map stop markers and popups were rendered.
- Browser checks confirmed that geolocation is not requested on page load;
  simulated permission denial is explained; a simulated successful browser
  geolocation is labelled as the user's current location; demo and manual map
  selection remain clearly distinct from GPS. Location success/denial were
  exercised with browser geolocation stubs, not physical GPS hardware.
- A real FastAPI route-hour request was exercised from the browser. At Route
  JAK.40, direction 1, 07:00 it returned a 1.95 tap-in transactions/hour
  model estimate and a historical route/direction/hour average of 1.91 across
  22 groups. The historical alternative at 10:00 was 1.00; it was labelled as
  historical, not a crowd guarantee.
- At a 390px mobile viewport, the map measured 320px high and document
  `scrollWidth` equalled `clientWidth` (no horizontal overflow).
- User coordinates were not present in the demand request or persisted as
  predictions. OpenStreetMap tile availability depends on external network
  access; tile requests disclose the displayed map area.

## Final QA audit (2026-12-21)

### Results

| Area | Result | Evidence |
| --- | --- | --- |
| Geolocation | PASS (simulated) | The browser stub recorded zero Geolocation API calls on page load and one after pressing **Gunakan Lokasi Saya**. Success, permission-denied (`1`), unavailable (`2`), and timeout (`3`) callbacks showed the corresponding UI states. No physical GPS device or native browser permission dialog was tested. |
| Demo location | PASS | Harapan Indah is labelled **LOKASI DEMO**, not GPS, and is anchored at the source stop `Kota Harapan Indah 1`. |
| Stop data and coordinates | PASS | The reference files contain 221 unique route codes, 17,494 aggregated route-stop records, and 5,839 unique stop IDs with coordinates. All coordinate values are finite and within latitude `[-90, 90]` and longitude `[-180, 180]`; observed Jakarta bounds were latitude `-6.394973` to `-6.089429`, longitude `106.614730` to `107.023950`. The generator also found no conflicting coordinates for a stop ID and no duplicate composite route-stop keys. |
| Nearby-stop calculation | PASS | Existing Node tests passed for a known Haversine distance, radius filtering, nearest-first ordering, and source-row immutability. In browser demo mode at the Harapan Indah source coordinate, the 1 km radius returned 16 stops, beginning at 0 m, 42 m, and 386 m. |
| Demand source and model | PASS | A real FastAPI `POST /predict` and Laravel demand request for `JAK.40`, direction 1, 2026-12-21 at 07:00 returned model `Linear Regression`, value `1.95` recorded tap-in transactions/hour, and `model_status=used`. The model target is `passenger_count`; its features are route, direction, hour, weekday/weekend, and historical lags. User coordinates are not model inputs. |
| Historical comparison | PASS | `data/processed/transjakarta_hourly_observed.csv` covers 2023-04-01 through 2023-04-30. At JAK.40/direction 1/07:00, the historical average was `1.9091` transactions/hour across 22 observed groups; 10:00 was `1.00` and was selected as the lowest other observed hour. This is a historical comparison, not a crowd forecast or guarantee. |
| Classification | PASS | The existing tercile method classifies against system-wide hourly historical-average thresholds. For the inspected response these were approximately `1.32099` and `1.80387`; the `1.95` model estimate was classified High. |
| Data integrity | PASS | Re-running `RouteReferenceSeeder` left counts unchanged: 221 routes, 17,494 stop rows, 0 prediction rows, and 0 SUS response rows before and after. The seeder uses `insertOrIgnore` for unique route codes and `upsert` for the composite route-stop key; it has no delete/truncate operation. Database unique indexes reinforce those keys. |
| Model/training artifacts | PASS | No training or inference files were edited during this audit. SHA-256 fingerprints were recorded for the raw CSV, model-ready CSV, model artifact, metadata, and metrics to aid later comparison; see the audit notes below. |
| Automated tests | PASS | Full isolated PHPUnit suite: 10 tests, 58 assertions. Geospatial Node suite: 2 tests passed. |
| Build and services | PASS | `docker compose config --quiet` passed. Vite production build succeeded. MySQL, Laravel/PHP-FPM, and FastAPI reported healthy; Nginx and Vite were running. App pages, FastAPI `/health`, `/model-info`, and Vite HMR/CSS URLs returned HTTP 200. Vite emitted a non-blocking notice that optional `fontaine` is absent. |
| Regression pages | PASS | Dashboard `/`, prediction `/predict`, route analytics `/routes`, historical `/historical`, journey planner `/journey-planner`, SUS `/sus`, and Smart Nearby Transit `/smart-nearby-transit` rendered in the browser; direct HTTP checks returned 200 for the primary app pages. |
| Responsive layout | PASS | At desktop 1365 px, tablet 768 px, and mobile 390 px, the checked pages had no document-level horizontal overflow after layout settled. The route table is intentionally in an `overflow-x-auto` container on narrow screens. |

### Data and artifact fingerprints

Captured during this audit; these are reference fingerprints, not a comparison
to a pre-audit baseline:

| File | SHA-256 |
| --- | --- |
| `data/raw/transjakarta.csv` | `CF384438075DCA3F56221E0FAC5D57E8C58A6E0C186F60DF2015D70BB1B17B80` |
| `data/processed/transjakarta_model_ready.csv` | `7F750582C61768AD1FD13D2B12D1AA7F07692A5E7BBE951D85F9FF41F528F6B3` |
| `ml_service/models/best_model.joblib` | `3CC974CD7F53A02D30D6D45ACD022DEEEBD0BAAA91C3741C418470270F0490B7` |
| `ml_service/artifacts/model_metadata.json` | `D2B2F0BC04342C65A44C4610BA8844D261153129B000BCE9413B5AD44E4D6B82` |
| `ml_service/artifacts/model_metrics.json` | `EE49BA7FCD0391070D6158D707DEA0BA1F71A7212ECA704EA14895A108E3C24B` |

### Bugs and limitations

- No blocking functional defect was reproduced in the audited Smart Nearby
  Transit flow. An older shared browser tab showed 502, but fresh HTTP and
  browser checks returned 200 for the current stack.
- One initial manual FastAPI probe failed because PowerShell quoting produced
  malformed JSON. Repeating the request with standard-library JSON encoding
  returned HTTP 200; this was a test-command issue, not an application failure.
- Real hardware GPS accuracy, actual device-level permission prompts, and
  location behavior outside the simulated browser callbacks remain untested.
- Stop coordinates are source-reported from `data/raw/transjakarta.csv`, not
  independently verified GTFS coordinates. OSM tile access requires internet
  and exposes the approximate displayed map area to that provider.
- Historical data covers April 2023 only. The inspected 2026 model request is
  outside the training period and must not be interpreted as a validated future
  forecast. Demand estimates describe route/direction-level recorded tap-ins,
  not stop-level activity, waiting passengers, real-time counts, or vehicle
  occupancy. No live vehicle positions are shown.
- The Vite build succeeds despite the optional `fontaine` optimization notice.

### Demonstration readiness

Suitable for a controlled academic prototype demonstration when the historical
period, unverified coordinate provenance, simulated GPS test scope, and
route-level transaction-demand limitations are stated. It is not validated for
operational dispatch, live crowding, occupancy, or travel-time decisions.

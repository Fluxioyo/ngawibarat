# Project Status

## Completed system

- Chronologically evaluated demand model and FastAPI inference service.
- Laravel application for the dashboard, model predictions, historical data,
  route analytics, SUS questionnaire, and protected SUS results.
- Docker Compose environment for Nginx, Laravel/PHP-FPM, MySQL, FastAPI, and
  Vite.
- Source-based route directory and historical demand insights.
- Separate, visibly labeled demo journey planner.

## Verified dataset facts

- Raw source: approximately 189,500 transactions; personal/payment identifiers
  are excluded from model features and route-reference exports.
- Observed hourly population: 93,212 date/corridor/direction/hour groups,
  April 1–30, 2023.
- These observed groups sum to 182,520 tap-in transactions.
- Model-ready population: 11,194 rows; it is a subset for model training, not
  the denominator for historical dashboard totals.
- 221 route IDs have a single source-provided `corridorName` in the inspected
  source. These labels are not independently verified.
- The source does not identify a transport mode or validated origin/destination
  fields. Such metadata remains unset. Stop references are grouped observed
  tap-in/tap-out points, not a complete route sequence.

## Dashboard behavior

- Route directory can be searched and filtered by route and date range.
- Transport-mode control is intentionally disabled while the source has no
  mode classification.
- Historical charts and insights use observed hourly records, expose their
  population and dates, and do not treat absent groups as zero.
- The Harapan Indah–Pulo Gadung itinerary, stops, transfer, and duration are
  demo values. Its historical hourly context is descriptive and is not sent to
  the model or stored as a prediction.
- Existing prediction and SUS workflows remain separate from the route/demo
  information.

## Smart Nearby Transit

- Added `/smart-nearby-transit` with a Leaflet/OpenStreetMap map, voluntary
  browser geolocation, manual map placement, and a clearly marked Harapan
  Indah demo position anchored at the source stop `Kota Harapan Indah 1`.
- GPS coordinates remain in browser memory; nearby-stop and demand requests do
  not include the user's coordinates. OpenStreetMap receives tile requests for
  the displayed map area, which is disclosed in the UI.
- Imported source-reported coordinates for 5,839 unique route-associated stop
  IDs after checking ID/name/coordinate consistency across the tap-in and
  tap-out source fields. Coordinates are labelled unverified and are not
  represented as GTFS data. Transport mode remains hidden unless verified.
- Distances are sorted and filtered in the browser using Haversine; the user
  can choose 500 m, 1 km, 2 km, or 5 km.
- Demand uses the existing FastAPI model only for supported route/date/hour/
  direction predictions of recorded tap-in transactions per hour. Otherwise
  it shows historical route/direction/hour observations. Classification uses
  the established historical tercile thresholds, and alternative times
  compare actual historical averages.
- No live occupancy, stop-level model prediction, passenger count, or live
  vehicle position is claimed. Historical data is from April 2023.

## Model and system limitations

- The data covers one month in April 2023. Early days have sparse extraction
  coverage; the reason is not established.
- Recorded tap-ins do not measure passengers on board.
- Route coverage is uneven. The model's estimates should not be generalized
  without further validation.
- The demo planner is not connected to a validated route network, current
  service data, travel-time feed, or fares.

## Operations and tests

Docker startup applies pending non-destructive migrations, then imports
source-labelled route references with an idempotent seeder. It does not wipe
tables or run destructive migrations. See [DOCKER_SETUP.md](DOCKER_SETUP.md)
for startup, migrations, isolated PHPUnit execution, and safe reset guidance.
Measured validation results are recorded in [TESTING_REPORT.md](TESTING_REPORT.md).
Temporary classroom HTTPS access is prepared through an optional Cloudflare
Quick Tunnel Compose profile. FastAPI and MySQL remain private; the tunnel
targets Nginx only. The URL is temporary and the host laptop must remain
powered on and connected. See [PRESENTATION_SETUP.md](PRESENTATION_SETUP.md).

## Final QA audit (2026-12-21)

- **PASS:** 10 PHPUnit tests (58 assertions), 2 Haversine tests, Vite build,
  Compose configuration, Docker service status, and page-load regression checks.
- **PASS:** the browser makes no location request until the user presses the
  location button. Success, denied, unavailable, and timeout UI states were
  exercised with simulated browser callbacks; physical GPS was not tested.
- **PASS:** reference files contain 221 route codes, 17,494 aggregated
  route-stop records, and 5,839 unique stop IDs with valid in-range source
  coordinates. Harapan Indah demo mode found 16 stops within 1 km.
- **PASS:** a real JAK.40 FastAPI estimate returned 1.95 recorded tap-in
  transactions/hour at 07:00. Historical data for that route/direction showed
  1.91 at 07:00 and 1.00 at 10:00. The historical comparison and model output
  are not live crowd counts or occupancy.
- **PASS:** a repeat seeder run left route/stop counts unchanged; its route
  insert and stop upsert operations do not delete data. No model or training
  files were edited during the audit.
- **PASS:** dashboard, prediction, route analytics, historical data, journey
  planner, SUS, and Smart Nearby Transit rendered at desktop, tablet, and
  mobile widths without document-level horizontal overflow. The route table
  uses an internal horizontal-scroll container on narrow screens.

The application is suitable for a **controlled academic prototype
demonstration**, with the April 2023 data period, source-reported/unverified
stop coordinates, simulated GPS test scope, and route-level transaction-demand
limitations disclosed. It is not validated for production operations, live
crowding, passenger occupancy, or travel-time decisions. See the detailed
[final QA results](TESTING_REPORT.md#final-qa-audit-2026-12-21).

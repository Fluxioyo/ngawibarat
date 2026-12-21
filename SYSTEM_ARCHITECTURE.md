# System Architecture

## Runtime flow

- Browser requests enter Nginx on host port 8080 and are forwarded to Laravel
  PHP-FPM.
- Laravel renders Blade pages and reads MySQL for prediction history, SUS
  responses, and source-labelled route metadata.
- Descriptive demand analytics stream
  `data/processed/transjakarta_hourly_observed.csv`; this population includes
  all observed date/corridor/direction/hour groups.
- Model training and inference continue to use the model-ready feature data.
  Laravel sends prediction requests to FastAPI at
  `http://ml_service:8000`; the trained model and prediction behavior are
  unchanged.
- Vite serves Laravel's existing front-end assets and development HMR.
- `/smart-nearby-transit` loads public stop-reference JSON and route-hour demand
  context through Laravel. Browser geolocation and manual map coordinates stay
  client-side; the demand request contains only route, direction, local date,
  and hour.
- The browser applies Haversine distance/radius filtering and sorting to stop
  coordinates. Leaflet renders observed stop markers only. OpenStreetMap tile
  requests reveal the displayed map area to its tile provider.

## Route metadata and provenance

- `route_metadata` stores source route IDs, the source-provided
  `corridorName`, optional future mode/origin/destination fields, and explicit
  verification/provenance status. The imported labels are not independently
  verified; mode and endpoints remain unset.
- `route_stops` stores grouped tap-in/tap-out stops observed in raw transaction
  records, with source-reported coordinates from the raw stop-coordinate
  columns. Cross-role stop IDs were checked for consistent names and
  coordinates before import. Coordinates are labelled
  `source_reported_unverified`; they are not independently verified GTFS data.
  It is not a full stop sequence, timetable, or route map.
- `src/build_route_reference.py` reads only corridor/stop columns and writes
  the aggregate route and stop CSV reference files, including only stop
  coordinates and provenance. Payment-card and transaction identifiers are
  not written to those files.
- The Harapan Indah demo position is anchored at the source coordinate for
  `Kota Harapan Indah 1`, explicitly labelled as demo data, and is not treated
  as browser GPS.
- The Docker entrypoint applies pending non-destructive migrations and runs
  `RouteReferenceSeeder`. Route rows are inserted only when absent; observed
  stop counts are upserted. No database reset is run at startup.
- The journey planner uses static, visibly labeled demo values in a separate
  service and does not call FastAPI or add simulated data to historical tables.

## Services

| Service | Responsibility |
| --- | --- |
| Nginx | Application HTTP entry point on `localhost:8080` |
| `laravel_app` | Laravel/PHP-FPM UI, validation, DB access, and prediction client |
| MySQL | Persistent prediction, SUS, and route-reference storage |
| `ml_service` | Private FastAPI inference and trained model on Docker network port 8000 |
| `frontend` | Vite development server/HMR on `localhost:5173` |
| `cloudflared` | Optional Quick Tunnel profile; proxies only Nginx for temporary HTTPS demo access |

Services use a dedicated Compose network. Internal URLs are `mysql:3306` and
`http://ml_service:8000`; browser-facing URLs use `localhost`.

## Data interpretation

- `passenger_count` is recorded tap-in transaction demand, not vehicle
  occupancy.
- Missing date/route/direction/hour groups are unknown and remain absent; they
  are not filled with zero for analytics.
- Hourly averages divide transactions by the number of observed
  route/direction/hour groups for that hour.
- Planner demand bands use the one-third and two-thirds quantiles of historical
  hourly averages with linear interpolation. They describe the recorded
  April 2023 distribution, not a future prediction.
- Smart Nearby Transit uses the same historical tercile thresholds. A supported
  route uses the existing FastAPI route/date/hour/direction model output, whose
  target remains recorded tap-in transactions per hour. An unsupported route
  uses its historical route/direction/hour mean. The alternative-hour panel
  compares observed route/direction averages from April 2023. Neither represents
  stop-level demand, live passenger counts, vehicle occupancy, or vehicle
  locations.
- Precise browser location is neither sent to Laravel nor stored in MySQL.
  The only browser-to-server demand parameters are route, direction, local
  date, and hour. The map provider can infer the approximate visible map area
  from tile requests.
- The route display does not infer a transport mode or split labels into
  verified origins and destinations.

## Environment

- `AI_SERVICE_URL`: FastAPI base URL inside Compose.
- `AI_SERVICE_TIMEOUT`: prediction request timeout.
- `SUS_ADMIN_PASSWORD`: password for protected SUS results.
- Database credentials are configured only in the ignored `.env.docker`.

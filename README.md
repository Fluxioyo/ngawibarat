# TransJakarta Demand Predictor

## Objective

The project predicts the number of recorded TransJakarta tap-in transactions per
date, corridor, direction, and hour. The target name is `passenger_count`.
This means transaction demand, not the actual number of people onboard a bus.

## Dataset

The original source is `data/raw/transjakarta.csv`. It contains approximately
189,500 records and 22 columns for April 2023. The raw CSV must remain unchanged
and should be loaded only by preprocessing code.

The preliminary observed-hour aggregation is
`data/processed/transjakarta_hourly_aggregated.csv`. The audit summary is
`data/reference/transjakarta_data_audit.csv`. Neither derived file is training
data or a replacement for the raw source.

Payment-card identifiers and names are excluded from preprocessing features.
Missing hourly combinations remain `NaN`; this project does not assume that an
missing record means zero transactions. Lag and rolling values are calculated
only from earlier observations in each corridor-direction sequence.

## Project Structure

```text
ngawibarat/
├── data/
│   ├── raw/             Original source data
│   ├── processed/       Aggregated and feature-engineered outputs
│   └── reference/       Audit/reference summaries
├── notebooks/           Interactive preprocessing work
├── src/                 Modular Python implementation
├── models/              Future trained model artifacts
├── reports/             Future reports and visualizations
├── requirements.txt
├── README.md
└── .gitignore
```

## Installation

From the project root:

```powershell
python -m venv .venv
.venv\Scripts\Activate.ps1
python -m pip install -r requirements.txt
```

Large datasets should not normally be committed to a public Git repository.
The raw and generated processed CSV files are explicitly excluded by
`.gitignore`. This avoids publishing large datasets in Git history. The data
can instead be shared through Git LFS, a private repository, or an external
data-hosting location. The exclusion is documented here and in `.gitignore`;
no local CSV is silently lost or deleted.

## Run Preprocessing

After installing dependencies:

```powershell
python src/preprocessing.py
```

The script resolves paths from the project root, so it can be run from any
current working directory. It creates the observed hourly aggregation, a panel
that preserves unknown hours as `NaN`, and model-ready rows with complete lag
and rolling features.

### Preprocessing methodology

1. Load `data/raw/transjakarta.csv` without modifying it.
2. Check the schema, missing values, duplicate rows, and duplicate transaction
   IDs.
3. Parse `tapInTime` as a datetime.
4. Exclude rows with a missing or blank `corridorID`; exclude rows with an
   invalid `tapInTime`. Missing tap-out or payment fields do not cause a tap-in
   record to be discarded because the target comes from `tapInTime`.
5. Count transactions per date, corridor, direction, and hour.
6. Build a chronological hourly panel for every observed corridor-direction
   sequence. Unobserved hours remain `NaN`.
7. Add calendar fields and corridor-direction-specific historical features.

### Feature definitions

- `hour`: Hour of the timestamp, from 0 through 23.
- `day_of_week`: Monday-based calendar day from 0 through 6.
- `is_weekend`: 1 for Saturday or Sunday, otherwise 0.
- `lag_1`: The preceding hourly `passenger_count` in the same corridor and
  direction.
- `lag_24`: The `passenger_count` from 24 hourly positions earlier in the same
  corridor and direction.
- `rolling_3`: Mean of the three preceding hourly observations, using no current
  timestamp, for the same corridor and direction.

Lag and rolling features are created with chronological shifts and grouping.
They do not use future observations. A missing hourly target is retained as
`NaN`; it is not replaced with zero because missing data may mean no recorded
transaction or unrecorded activity.

### Validated preprocessing outputs

The first M2 execution reported:

- 189,500 raw rows and 22 columns.
- 6,980 rows excluded because `corridorID` was missing.
- 182,520 clean rows available for aggregation.
- 93,212 observed hourly rows.
- 221 unique corridor IDs.
- 2 directions.
- Date range: April 1–30, 2023.
- 300,024 panel rows.
- 11,194 model-ready rows with complete target and feature values.

The generated 93,212 observed rows match the preliminary aggregation on every
key and `passenger_count`. The preliminary aggregation file is read only and is
not overwritten.

The existing notebook also documents the preprocessing steps. Open it with:

```powershell
jupyter notebook notebooks/preprocessing_transjakarta.ipynb
```

Its data path was updated for the `notebooks/` location. The original notebook
content was backed up outside the project before that update.

## Current Development Status

- Raw data, validated preprocessing outputs, audit, notebook, EDA reports, and
  figures are preserved.
- `src/train.py` compares a baseline, Linear Regression, and Random Forest using
  a chronological 80/20 split.
- `ml_service/` contains the trained model, measured evaluation artifacts, and
  FastAPI inference endpoints.
- `laravel_app/` contains the integrated dashboard, predictions, analytics,
  history, and SUS workflows.
- The Docker Compose stack and setup instructions are in
  [DOCKER_SETUP.md](DOCKER_SETUP.md).

## Known Limitations

- Missing hourly records may represent no transactions or unrecorded data.
- This dataset measures tap-in transaction demand, not actual bus occupancy.
- The available period is one month, April 2023.
- The chronological holdout R² is modest; predictions should be treated as
  estimates and not generalized beyond the available data without further
  validation.

## Integrated Application

The repository now includes:
- `ml_service/`: FastAPI inference API and trained model artifacts.
- `laravel_app/`: Laravel dashboard, prediction, analytics, historical data, and SUS modules.
- `src/train.py`: chronological model benchmarking.
- `src/evaluate.py`: saved evaluation artifact reader.

For the full Docker development environment, follow [DOCKER_SETUP.md](DOCKER_SETUP.md).
It runs Laravel, Nginx, MySQL, FastAPI, and Vite with `docker compose up -d`.

For a temporary classroom HTTPS demo, follow
[PRESENTATION_SETUP.md](PRESENTATION_SETUP.md). It starts an isolated Cloudflare
Quick Tunnel profile that targets Nginx only. FastAPI and MySQL remain on the
private Docker network and are not published to the host or internet.

### Start the services

```powershell
docker compose up -d
```

Open `http://localhost:8080`. Docker runs Laravel, MySQL, FastAPI, Nginx, and
Vite; no host-installed application runtimes are needed. See
[DOCKER_SETUP.md](DOCKER_SETUP.md) for first-time setup, migrations, tests, and
troubleshooting.

### Dashboard and route data

- Historical analytics use all 93,212 observed hourly groups (182,520 recorded
  tap-ins), not only the 11,194 model-ready rows. Missing groups are not
  interpreted as zero demand.
- The route directory searches 221 source route IDs and supports route/date
  filters. Transport-mode filtering remains disabled until the source provides
  a verifiable mode.
- Route labels retain the source `corridorName` and are marked
  source-provided/unverified. Displayed tap-in/tap-out points are observed
  transaction endpoints, not a complete or verified stop sequence. The
  reference generator emits route and aggregated stop fields only; it does not
  copy payment-card IDs, passenger names, or transaction IDs:

  ```powershell
  python src/build_route_reference.py
  ```

- The Harapan Indah–Pulo Gadung journey planner is a visibly labeled demo.
  Simulated stop names and duration are isolated from the real prediction
  service. Its demand context is a descriptive historical hourly average, not
  a route-specific or real-time forecast.

### Smart Nearby Transit

Open `http://localhost:8080/smart-nearby-transit` to find nearby source-observed
stops. The page asks for browser location only after the user presses **Gunakan
Lokasi Saya**. GPS coordinates remain in browser memory and are not sent
to Laravel or stored in MySQL. Manual map selection and the clearly labelled
**Coba Demo: Harapan Indah, Bekasi** option are available without GPS; the demo
position is anchored at the source stop `Kota Harapan Indah 1` and is never
identified as a user's actual location.

The route-reference generator adds source-reported coordinates from the raw
tap-in/tap-out stop-coordinate fields to the existing aggregated stop export.
The imported 5,839 unique route-associated stop IDs have internally consistent
coordinates in the inspected source, but these are not independently verified
GTFS coordinates. Route codes are shown as observed associations, and a
transport mode is shown only when its metadata is verified. Haversine distances
are calculated in the browser; selectable search radii are 500 m, 1 km, 2 km,
and 5 km. OpenStreetMap tile requests disclose the visible map area to that
provider.

Demand context is route- and direction-level only. For routes supported by the
existing FastAPI model, the page uses its route/date/hour/direction prediction
for recorded tap-in transactions per hour. Unsupported routes use the
historical route/direction/hour average from
`data/processed/transjakarta_hourly_observed.csv`. The Low/Moderate/High bands
use the existing historical tercile thresholds (Permintaan Rendah/Sedang/Tinggi);
alternative hours compare
observed hourly averages. Neither the estimate nor recommendation represents
live passenger counts, stop-level demand, vehicle occupancy, or live vehicle
positions. The available historical data covers April 2023.

## Documentation map

- [Project status](PROJECT_STATUS.md)
- [Model documentation](MODEL_DOCUMENTATION.md)
- [System architecture](SYSTEM_ARCHITECTURE.md)
- [Testing report and final QA audit](TESTING_REPORT.md)
- [Docker setup](DOCKER_SETUP.md)
- [API documentation](API_DOCUMENTATION.md)
- [SUS evaluation](SUS_EVALUATION.md)
- [Exploratory data analysis](reports/eda_findings.md)
- [Temporal feature audit](reports/m2_temporal_audit.md)
- [Targeted EDA validation](reports/m3_1_validation.md)

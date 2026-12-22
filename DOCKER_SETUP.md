# Docker Setup

The development Compose stack runs Laravel 13/PHP-FPM, Nginx, MySQL 8.4, the
trained FastAPI model service, and the Laravel Vite development server.
Application code is mounted for live edits only through
`docker-compose.override.yml`. Production Compose uses
`docker-compose.production.yml`, immutable images, and does not publish Vite.

## Prerequisites

- Docker Desktop with the Docker Compose v2 plugin (or Docker Engine and
  Compose v2).
- At least 4 GB of free memory for MySQL, PHP, Node/Vite, and Python together.
- The model-ready dataset at
  `data/processed/transjakarta_model_ready.csv`, observed dataset at
  `data/processed/transjakarta_hourly_observed.csv`, route-reference CSVs in
  `data/reference/`, and trained model at
  `ml_service/models/best_model.joblib`.

No host-installed PHP, Composer, Python, MySQL, or Node.js is needed.

## First-time setup (PowerShell)

From the repository root:

1. Create a private environment file. This does not replace Laravel's
   `laravel_app/.env`:

   ```powershell
   Copy-Item .env.docker.example .env.docker
   ```

2. Edit `.env.docker`. Set a new random `DB_PASSWORD` and the same value for
   `MYSQL_PASSWORD`; set a different random `MYSQL_ROOT_PASSWORD` and a strong
   `SUS_ADMIN_PASSWORD`. Keep the credentials private.
3. Build the application images:

   ```powershell
   docker compose build
   ```

4. Generate the Laravel key inside the built PHP image:

   ```powershell
   docker compose run --rm --no-deps --entrypoint php laravel_app artisan key:generate --show
   ```

   Copy the displayed key into `APP_KEY` in `.env.docker`. Keep it stable
   between restarts.
5. Start all services:

   ```powershell
   docker compose up -d
   ```

   Laravel waits for healthy MySQL and FastAPI services, then runs the
   non-destructive `php artisan migrate --force` command and the idempotent
   `RouteReferenceSeeder` before starting PHP-FPM. Migrations only apply
   pending schema changes; they do not erase or reset existing data. The
   seeder inserts missing source route labels and upserts aggregated observed
   stop counts without deleting existing rows.
6. Confirm startup and open the application:

   ```powershell
   docker compose ps
   ```

   - Laravel: <http://localhost:8080>
   - Vite dev server: <http://localhost:5173>
   - SUS admin results: <http://localhost:8080/admin/sus/login>

The same file and commands work on other platforms; use `cp` instead of
`Copy-Item` in a POSIX shell.

## Temporary Cloudflare Quick Tunnel

FastAPI and MySQL are private Compose-network services. Only Nginx is targeted
by the optional tunnel profile:

```powershell
docker compose stop frontend
Remove-Item -Force laravel_app\public\hot -ErrorAction SilentlyContinue
docker compose up -d
docker compose --profile tunnel up -d cloudflared
docker compose logs -f cloudflared
```

Copy the generated `https://*.trycloudflare.com` URL from the logs. The URL is
temporary and may change after restarting. Stop the tunnel with:

```powershell
docker compose stop cloudflared
docker compose rm -f cloudflared
docker compose up -d frontend
```

See [PRESENTATION_SETUP.md](PRESENTATION_SETUP.md) for the complete
student-facing checklist and troubleshooting runbook.

## Subsequent startup and shutdown

```powershell
docker compose --env-file .env.docker up -d --build
docker compose --env-file .env.docker down
```

`docker compose down` stops and removes containers but preserves MySQL and
other named volumes.

Development configuration is loaded explicitly with `--env-file .env.docker`.
This command includes `docker-compose.override.yml`, which adds host port 8080,
host port 5173 for Vite, source bind mounts, and
`SESSION_SECURE_COOKIE=false`.

Validate development interpolation only:

```powershell
docker compose --env-file .env.docker config
```

## Production Compose

Production must be rendered and started with both Compose files and a populated
secret environment file:

```powershell
docker compose --env-file .env.production `
  -f docker-compose.yml `
  -f docker-compose.production.yml config

docker compose --env-file .env.production `
  -f docker-compose.yml `
  -f docker-compose.production.yml up -d --build
```

The production override requires `APP_KEY`, the canonical `APP_URL`,
`MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD`, and `SUS_ADMIN_PASSWORD_HASH`.
It enables secure cookies by default and removes host port mappings. Coolify
can route the internal Nginx container port 80 through its Traefik network
without publishing port 8080 or 5173.

## Useful commands

```powershell
# Follow all service logs
docker compose logs -f

# Follow one service
docker compose logs -f laravel_app

# Apply any pending migrations manually
docker compose exec laravel_app php artisan migrate --force

# Run PHPUnit with an isolated, in-memory SQLite database
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= -e SESSION_DRIVER=array -e CACHE_STORE=array -T laravel_app php artisan test

# Check service health
docker compose ps

# Validate Compose configuration
docker compose config

# Rebuild images, then recreate containers
docker compose build
docker compose up -d
```

The application entrypoint automatically applies pending migrations at startup.
The manual migration command is useful after adding migrations while the stack
is already running.

Route reference data is prepared from the raw CSV into two aggregate files:
`data/reference/transjakarta_route_metadata.csv` and
`data/reference/transjakarta_route_stops.csv`. Only route labels, stop
identifiers/names, direction, sequence, and observation counts are exported;
payment-card and transaction identifiers are not. When intentionally
regenerating them from the original dataset, run from the repository root:

```powershell
python src/build_route_reference.py
```

The raw dataset is not mounted into the Laravel container. If the reference
files are missing, the Laravel entrypoint reports an error instead of silently
starting with incomplete route information.

The test command explicitly overrides the app's MySQL environment so tests
using `RefreshDatabase` cannot reset or modify the persistent development
database.

## Assets and Vite HMR

The Laravel image builds a Vite manifest and compiled Tailwind CSS for
production-style serving. The Compose `frontend` service runs Vite in
development mode on `0.0.0.0:5173`; its HMR client is configured for
`localhost:5173` in the host browser. Laravel's Blade layout uses `@vite`, so
the public browser only requests host-accessible URLs.

If dependency manifests change, rebuild the affected images. Existing
dependency volumes are intentionally retained. To refresh only dependencies,
remove the relevant service containers and named dependency volume before
restarting:

```powershell
docker compose down
docker volume rm ngawibarat_laravel_vendor ngawibarat_frontend_node_modules
docker compose build
docker compose up -d
```

If the Compose project has a different name, inspect it with
`docker volume ls` and remove only its Laravel vendor and frontend node_modules
volumes. This does not remove MySQL data.

## Safe local reset

For a normal restart, use `docker compose down` followed by `docker compose up
-d`; this preserves the database. Back up any data you need before deleting
volumes.

**Destructive reset:** `docker compose down --volumes` deletes the local MySQL
database and all other Compose volumes. Use it only when you explicitly want a
fresh local database and accept losing all stored predictions and SUS
responses. Never use `migrate:fresh` or `db:wipe` for routine startup.

## Troubleshooting

- **Compose reports `.env.docker` is missing:** copy
  `.env.docker.example` to `.env.docker` and configure the required values.
- **Laravel exits because `APP_KEY` is empty:** generate one using the command
  above, save it in `.env.docker`, then run `docker compose up -d`.
- **MySQL fails to initialize:** check that `DB_PASSWORD` and
  `MYSQL_PASSWORD` match. Existing database volumes retain the credentials
  from their first initialization; changing passwords in `.env.docker` alone
  does not alter an existing MySQL account. Preserve the volume and update the
  account deliberately, or back up data before any reset.
- **Prediction service is unavailable:** check
  `docker compose logs ml_service` and confirm `AI_SERVICE_URL` is
  `http://ml_service:8000`.
- **CSS/HMR is not available:** wait for `frontend` to report Vite ready, then
  reload the page. Confirm `http://localhost:5173` is reachable and that
  Laravel's `public/hot` points to `http://localhost:5173`.
- **Port conflict:** stop the other process using 8080 or 5173 before
  starting Compose.
- **Changes to Composer/npm dependencies are not reflected:** rebuild images
  and refresh only the Laravel vendor/frontend node_modules volumes as
  described above. Keep the MySQL volume.

# Presentation Setup

This runbook starts the existing Docker application for a classroom demo.
Cloudflare Quick Tunnel provides temporary HTTPS access and does not require a
paid domain or tunnel token. The host laptop must remain online and powered
on. A tunnel URL is temporary and may change whenever the tunnel restarts.

## Before the presentation

Copy the private environment template if `.env.docker` does not exist:

```powershell
Copy-Item .env.docker.example .env.docker
```

Set unique values for `DB_PASSWORD`, `MYSQL_PASSWORD`,
`MYSQL_ROOT_PASSWORD`, and `SUS_ADMIN_PASSWORD`. Keep `APP_DEBUG=false` and
`APP_ENV=production` for public demonstrations. `APP_KEY` must be generated
and kept in `.env.docker`.

## Local startup

From the repository root:

```powershell
docker compose build
docker compose up -d
docker compose ps
docker compose config
```

Run migrations only if startup did not apply pending migrations or if you
manually changed migrations:

```powershell
docker compose exec laravel_app php artisan migrate --force
```

Open <http://localhost:8080>. Verify:

- `docker compose ps` reports nginx, Laravel, MySQL, and FastAPI healthy.
- `http://localhost:8080/up` responds successfully.
- Dashboard, prediction, route analytics, historical view, journey planner,
  SUS, and Smart Nearby Transit load.

Stop local services safely without deleting MySQL data:

```powershell
docker compose down
```

## Public demo startup

Before starting the public tunnel, stop the Vite dev server and remove its
generated hot-reload marker so the browser uses compiled production assets:

```powershell
docker compose stop frontend
Remove-Item -Force laravel_app\public\hot -ErrorAction SilentlyContinue
docker compose build laravel_app frontend
docker compose up -d
```

Start the normal stack and the tunnel:

```powershell
docker compose --profile tunnel up -d
docker compose ps
docker compose logs -f cloudflared
```

The generated Quick Tunnel address is the `https://*.trycloudflare.com` URL
printed in the Cloudflare logs. Copy it into a browser. Stop log following with
`Ctrl+C`.

Verify locally and publicly:

```powershell
curl.exe http://localhost:8080/
docker compose exec laravel_app php artisan route:list
docker compose exec ml_service python -c "import urllib.request; print(urllib.request.urlopen('http://127.0.0.1:8000/health', timeout=5).read().decode())"
```

Verify Laravel-to-FastAPI inference by opening the public Prediction page and
submitting a model-supported route, date, hour, and direction. You can also
test FastAPI privately:

```powershell
docker compose exec laravel_app curl -s http://ml_service:8000/health
```

FastAPI and MySQL ports are private and must remain unpublished in
`docker compose ps`.

Optional Cloudflare Access protection is not required by Quick Tunnel. It
requires an account and policy configuration and should be documented
separately before use.

## Stop the tunnel safely

Stop only the tunnel container, preserving application containers and MySQL:

```powershell
docker compose stop cloudflared
docker compose rm -f cloudflared
```

To restart local Vite development after the demo:

```powershell
docker compose up -d frontend
docker compose logs -f frontend
```

## Troubleshooting

### Nginx unavailable
- Run `docker compose ps nginx`.
- Check `docker compose logs nginx laravel_app`.
- Confirm port 8080 is not used by another process.

### Laravel 502
- PHP-FPM may still be starting or unhealthy. Check
  `docker compose logs laravel_app`.
- Verify MySQL and FastAPI are healthy, then recreate Laravel:
  `docker compose up -d --force-recreate laravel_app nginx`.

### FastAPI unhealthy
- Check `docker compose logs ml_service`.
- Verify `ml_service/models/best_model.joblib` and
  `ml_service/artifacts/model_metadata.json` exist.
- Confirm `AI_SERVICE_URL=http://ml_service:8000`.

### MySQL unhealthy
- Check `docker compose logs mysql`.
- Confirm `DB_PASSWORD` equals `MYSQL_PASSWORD`.
- Existing MySQL credentials are initialized only once. Do not reset volumes
  unless the loss of data is explicitly acceptable.

### Cloudflare Tunnel disconnected
- Check `docker compose logs cloudflared`.
- Restart `docker compose up -d cloudflared`.
- Quick Tunnel may require internet access and can disconnect during network
  interruptions.

### Quick Tunnel URL changed
- Restarting Cloudflared creates a new temporary URL. Read the new
  `trycloudflare.com` address from logs and update the audience-facing link.

### Vite asset problems
- Public demos must not contain `laravel_app/public/hot`.
- Stop the frontend and remove the hot file, rebuild Laravel, and restart.
- Local development requires the frontend and hot file:
  `docker compose up -d frontend`.

### Browser geolocation and HTTPS
- Geolocation normally requires HTTPS or localhost. The Quick Tunnel URL supplies
  HTTPS. The site requests location only after **Gunakan Lokasi Saya** is pressed.
- The Harapan Indah demo option and manual map selection work without GPS.

### Internet unavailable
- Keep a local screenshot or offline notes for backup. The local application
  remains usable, but OpenStreetMap tiles and Cloudflare public access require
  internet connectivity.

## Demo checklist

- [ ] Docker services report healthy
- [ ] Public Quick Tunnel HTTPS URL loads
- [ ] Dashboard loads and charts render
- [ ] Prediction page completes an inference
- [ ] Smart Nearby Transit loads stop data
- [ ] Harapan Indah demo fallback finds nearby stops
- [ ] Historical recommendations/alternative-hour view loads
- [ ] SUS questionnaire submits
- [ ] Protected SUS results require administrator login
- [ ] Layout is usable at 390 px mobile, 768 px tablet, and 1365 px desktop
- [ ] Host laptop remains powered on and internet-connected

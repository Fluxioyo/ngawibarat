# Phase 2 Remediation Report

**Final verdict:** **NOT READY**

## Code-Level Remediation

### P2-R01 - Laravel non-root PHP-FPM

- **Files:** `laravel_app/Dockerfile`, `laravel_app/docker/entrypoint.sh`
- **Changes:**
  - PHP-FPM image uses `USER www-data`.
  - Storage/bootstrap/cache directories remain owned by `www-data` at build.
  - Entrypoint no longer executes `chown`.
  - Laravel migrations and seed operations remain startup-compatible.
- **Verification:** Isolated runtime reported `uid=33(www-data)` and remained healthy.

### P2-R02 - FastAPI dedicated runtime user

- **Files:** `ml_service/Dockerfile`
- **Changes:**
  - Created system UID/GID 10001.
  - Copied model/data/application files with matching ownership.
  - Set `USER app`.
- **Verification:** Isolated runtime reported `uid=10001(app)`.

### P2-R03 - FastAPI internal authentication

- **Files:** `ml_service/app.py`, `laravel_app/app/Services/PredictionService.php`
- **Changes:**
  - Removed wildcard CORS.
  - Added `X-AI-Service-Token` validation for routes, model-info, analytics, and predict.
  - Health remains available for container health checks.
  - Added generic exception responses and server-side logging.
  - Laravel sends `AI_SERVICE_TOKEN` to all FastAPI calls.
- **Verification:** Missing token returned 401; valid dummy token returned 200.

### P2-R04 - Internal rate limiting

- **Files:** `ml_service/app.py`
- **Changes:** Added a 120-request-per-minute in-memory per-client limiter.
- **Limit:** Process-local only; not suitable as distributed protection.

### P2-R05 - Laravel abuse throttling

- **Files:** `laravel_app/routes/web.php`
- **Changes:**
  - Prediction POST: 10 attempts/minute.
  - SUS POST: 10 submissions/minute.
  - Nearby-demand GET: 30 requests/minute.

### P2-R06 - Defensive headers

- **Files:** `laravel_app/app/Http/Middleware/SecurityHeadersMiddleware.php`, `laravel_app/bootstrap/app.php`, `laravel_app/docker/nginx/default.conf`
- **Changes:** Added nosniff, frame denial, referrer policy, permissions policy, and secure-request HSTS.
- **Verification:** Nginx HTTP response contained the expected defensive headers.

### P2-R07 - Compose segmentation and resilience

- **Files:** `docker-compose.yml`
- **Changes:**
  - Added `edge`, `backend`, and `data` networks.
  - FastAPI/Mysql have no public host ports.
  - Added restart policies and resource limits.
  - Added `no-new-privileges` and capability drops to Laravel/FastAPI.
  - Nginx exposes only internal port 80.
- **Note:** Coolify's external Traefik network is intentionally not invented in repository configuration.

### P2-R08 - Base and dependency upgrades

- **Files:** `laravel_app/Dockerfile`, `laravel_app/Dockerfile.nginx`, `ml_service/Dockerfile`, `laravel_app/composer.lock`
- **Changes:**
  - PHP base moved to `php:8.3-fpm-trixie`.
  - Nginx pinned to `nginx:1.28.0-alpine-slim`.
  - Python image OS packages upgraded.
  - Setuptools pinned to 78.1.1 in the build.
  - league/commonmark upgraded 2.10.15 to 2.11.1.

### P2-R09 - SUS and Dynamic URL code

- Existing Phase 1 SUS authentication and trusted-proxy implementation was preserved.
- `DynamicPublicUrlMiddleware` remains in the repository but is not registered.

## Local Runtime Validation

- Laravel, MySQL, FastAPI, Nginx, and frontend containers started in an isolated project.
- Laravel, FastAPI, MySQL, and Nginx reported healthy.
- Laravel runtime UID: `www-data`.
- FastAPI runtime UID: `app/10001`.
- Laravel returned HTTP 200 for prediction.
- FastAPI returned missing-token 401 and valid-token 200.
- The prediction record was persisted in the isolated MySQL volume:
  route 1, direction 0, date 2026-12-22, hour 10,
  passenger demand 2.12, model Linear Regression.

## Remaining Risks

- Trivy reports unresolved critical/high OS package findings in built images.
- Direct rootless PHP-FPM runtime was not fully hardened with read-only filesystems or init-container migrations.
- MySQL TLS/grants/backup/restore require real VPS validation.
- FastAPI auth secret distribution and key rotation require Coolify/manual provisioning.
- CSP was not enforced to avoid breaking Chart.js/Leaflet assets.

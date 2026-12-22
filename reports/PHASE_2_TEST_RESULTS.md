# Phase 2 Test Results

## Laravel

Command:

```powershell
php artisan test
```

Result: passed, 26 tests and 105 assertions.

## FastAPI

Command:

```powershell
python -m unittest discover -s tests -p 'test_app.py'
```

Working directory: `ml_service`

Result: passed, 6 tests.

Coverage included health, missing/invalid/valid internal token, route catalogue,
prediction, and absence of wildcard CORS.

## Docker Compose

Development:

```powershell
docker compose --env-file .env.docker config --quiet
```

Result: passed.

Production with test placeholders:

```powershell
$env:APP_KEY='test-only-placeholder'
$env:APP_URL='https://test.example'
$env:MYSQL_PASSWORD='test-only-placeholder'
$env:MYSQL_ROOT_PASSWORD='test-only-placeholder'
$env:SUS_ADMIN_PASSWORD_HASH='test-only-placeholder'
$env:AI_SERVICE_TOKEN='test-only-placeholder'
docker compose -f docker-compose.yml -f docker-compose.production.yml config --quiet
```

Result: passed. Production includes no host Nginx, MySQL, FastAPI, or Vite port.

Without secrets:

```powershell
docker compose -f docker-compose.yml -f docker-compose.production.yml config --quiet
```

Result: failed safely and identified missing APP_KEY, APP_URL, MySQL, SUS hash,
and AI service token.

## Image Builds

Command:

```powershell
docker compose --env-file .env.docker build laravel_app nginx ml_service
docker compose -p phase2test --env-file .env.docker build --no-cache laravel_app
```

Result: Laravel, Nginx, and FastAPI images built successfully.

The final Laravel image was verified as Debian 13/Trixie.

## Container Runtime

Command:

```powershell
docker compose -p phase2test --env-file .env.docker up -d
docker compose -p phase2test --env-file .env.docker ps
```

Result: isolated stack started successfully with all application containers
healthy.

Additional runtime checks:

- Laravel: `uid=33(www-data)`.
- FastAPI: `uid=10001(app)`.
- Laravel storage and bootstrap/cache writable.
- Nginx HTTP 200.
- Defensive response headers present.
- FastAPI missing token 401.
- FastAPI valid token 200.
- Laravel prediction POST final status 200.
- Prediction record persisted with the verified values.

## PHP/Python Syntax

Laravel PHPUnit bootstrapped successfully and all PHP syntax checks passed in
the full test run.

## Dependency Scans

Composer:

```powershell
docker run --rm -v "${PWD}/laravel_app:/app:ro" -w /app composer:2 composer audit --locked --no-interaction
```

Result: no security vulnerability advisories after league/commonmark was upgraded
from 2.10.15 to 2.11.1.

npm:

```powershell
docker run --rm -v "${PWD}/laravel_app:/app" -w /app node:22-alpine npm audit --package-lock-only --omit=dev
```

Result: 0 vulnerabilities.

Python:

```powershell
python -m pip_audit -r ml_service/requirements.txt
```

Result: no known vulnerabilities at the time executed.

## Image Scans

Trivy was executed against Docker image tar files with:

```text
--severity HIGH,CRITICAL --exit-code 0
```

Initial Laravel: 217 OS findings, including 6 critical.

Final Laravel Trixie: 130 OS findings, 128 high and 2 critical.

Initial Nginx: 105 findings, including 8 critical.

Final slim Nginx: 31 findings, 29 high and 2 critical.

FastAPI: 53 Debian OS findings and an earlier setuptools finding. The final
direct image inspection showed setuptools absent rather than still at the old
vulnerable version.

The image scan is not a pass/fail absence claim. High/critical package findings
remain unresolved.

## Not Executed

- VPS/Coolify/Traefik deployment.
- Live public firewall testing.
- Real production secret rotation.
- External restore test.
- Database TLS certificate verification.
- Multi-node distributed FastAPI rate-limit testing.

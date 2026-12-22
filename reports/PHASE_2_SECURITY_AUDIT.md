# Phase 2 Security Audit

**Audit date:** 2026-12-22
**Scope:** Current repository after Phase 1 corrections
**Source modification:** No unrequested source changes

## Findings Before Implementation

### P2-F01 - PHP-FPM and application startup use a root-capable runtime

- **Severity:** MEDIUM
- **Affected files:** `laravel_app/Dockerfile:8-43`, `laravel_app/docker/entrypoint.sh:1-15`
- **Evidence:** The Laravel Dockerfile had no runtime `USER`; PHP-FPM and the entrypoint inherited the image startup identity. The entrypoint performed migrations and `chown` operations before starting PHP-FPM.
- **Impact:** Container compromise could grant application-process-level root privileges.
- **Remediation implemented:** PHP-FPM runtime switched to `www-data`; entrypoint no longer performs `chown`; image build owns storage and bootstrap/cache directories. Migrations remain in the startup entrypoint for compatibility.

### P2-F02 - FastAPI trusted every origin and had no internal authentication

- **Severity:** MEDIUM
- **Affected files:** `ml_service/app.py:10-15,31-58`
- **Evidence:** Wildcard CORS was enabled and routes had no authentication dependency. The service was internally reachable on the shared Compose network.
- **Impact:** A compromised container or future route exposure could call inference and analytics endpoints.
- **Remediation implemented:** Removed CORS middleware, added `X-AI-Service-Token` verification, and added an in-memory internal request rate limiter.

### P2-F03 - Public route abuse controls were incomplete

- **Severity:** MEDIUM
- **Affected files:** `laravel_app/routes/web.php:12-27`
- **Evidence:** Prediction, demand, and SUS submission routes had no route throttles.
- **Impact:** Automated abuse could consume database or model resources.
- **Remediation implemented:** Added route throttles for prediction, demand, and SUS submission.

### P2-F04 - Laravel and Nginx lacked explicit defensive response headers

- **Severity:** MEDIUM
- **Affected files:** `laravel_app/docker/nginx/default.conf:1-23`, Laravel middleware/bootstrap
- **Evidence:** No HSTS, CSP, frame, MIME-sniffing, referrer, or permissions policy was applied at the application/proxy layer.
- **Impact:** MIME sniffing, framing, unneeded browser capabilities, and HTTPS downgrade exposure were less constrained.
- **Remediation implemented:** Added Nginx headers and Laravel middleware headers. HTTPS responses receive HSTS only when the request is secure.

### P2-F05 - Container privileges and network isolation were not explicit

- **Severity:** MEDIUM
- **Affected files:** `docker-compose.yml:1-170`
- **Evidence:** All services shared one bridge network, containers had no restart/resource/no-new-privilege settings, and PHP/FastAPI remained root-capable.
- **Impact:** A compromise could reach unrelated services and consume excessive host resources.
- **Remediation implemented:** Added `edge`, `backend`, and `data` networks; added restart/resource limits; enabled `no-new-privileges` and capability drops for Laravel/FastAPI.

### P2-F06 - Composer CommonMark version had an advisory

- **Severity:** MEDIUM
- **Affected package:** `league/commonmark`
- **Evidence:** Composer audit found affected version 2.10.15 with fixed version 2.11.1.
- **Impact:** Potential memory exhaustion through crafted Markdown input.
- **Remediation implemented:** Updated lock/vendor to 2.11.1.

### P2-F07 - Container base images retained substantial OS vulnerabilities

- **Severity:** CRITICAL/HIGH
- **Affected files:** `laravel_app/Dockerfile:8`, `laravel_app/Dockerfile.nginx:8`, `ml_service/Dockerfile:1`
- **Evidence:** Trivy scans reported:
  - Initial Laravel image: 217 OS findings, 6 critical.
  - Initial Nginx image: 105 findings, 8 critical.
  - Initial FastAPI image: 53 OS findings.
  - Final Laravel Trixie image: 130 OS findings, 2 critical.
  - Final slim Nginx image: 31 findings, 2 critical.
- **Impact:** OS package vulnerabilities remain in base image layers and may affect network-facing or privileged components.
- **Remaining action:** Continue vendor/base-image patching and monitor fixed package availability.

## Remaining Findings

- MySQL runtime grants and TLS need VPS verification.
- Backups and restore tests are manual deployment requirements.
- Coolify MFA, firewall, SSH, and Traefik HTTPS need VPS configuration.
- Container image vulnerability findings remain despite base-image updates.
- FastAPI in-memory rate limiting is not distributed across replicas.

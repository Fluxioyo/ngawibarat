# Pre-Deployment Security Audit

**Project:** TransJakarta Demand Intelligence
**Audit date:** 2026-12-22
**Deployment target:** Niagahoster KVM 2, Debian 13, Coolify, Docker Compose, Traefik
**Audit scope:** Repository and static configuration only; no source code was modified.

> **Document status:** Historical pre-remediation baseline. The findings and
> remediation-state summary below describe the repository before Phase 1 and
> Phase 2 changes. Use [PHASE_2_REMEDIATION_REPORT.md](PHASE_2_REMEDIATION_REPORT.md)
> and [PHASE_2_TEST_RESULTS.md](PHASE_2_TEST_RESULTS.md) for the current
> implementation and validation status.

## 1. Executive Summary

**Final classification: NOT READY**

| Severity | Count |
|---|---:|
| CRITICAL | 0 |
| HIGH | 5 |
| MEDIUM | 10 |
| LOW | 2 |
| INFORMATIONAL | 0 |
| **Total findings** | **17** |

The application has important security controls already present: Laravel CSRF protection is active in the rendered POST forms, Blade output escaping is used, framework validation is applied to route inputs, SQL queries use Laravel's query builder in the audited paths, MySQL is not published by the Compose file, and `APP_DEBUG=false` is set for the Docker environment. No confirmed SQL-injection or unrestricted file-upload finding was identified.

However, five high-risk findings remain, including production secrets in the local Docker environment file, a publicly published Vite development server, a shared-password administrator login without brute-force protection or session regeneration, unset secure-cookie behavior, and writable bind mounts of application source. The FastAPI service is not authenticated or rate-limited, containers run with default root privileges, and the Compose deployment is not configured as a first-class Traefik/Coolify application.

## 2. Evidence and Scan Summary

### Executed checks

- Rendered Docker Compose with `docker compose config`; configuration resolved successfully.
- Inspected Laravel routes, middleware, controllers, validation, session configuration, Nginx configuration, Dockerfiles, and database migrations.
- Ran `pip-audit` against `ml_service/requirements.txt`: **no known vulnerabilities were reported**.
- Attempted `npm audit` and Composer audit, but the local host lacked Docker Engine connectivity and host `npm`/`composer` executables. These scans were therefore **not completed**.
- The root Python requirements and package manifests were inspected manually.
- No application service was started and no destructive command was executed.

### Not inspected or limitations

- Runtime response headers and live Coolify/Traefik behavior could not be inspected.
- Debian host and VPS firewall configuration do not exist in the repository.
- Coolify dashboard settings and secrets were not accessible.
- No container image build or runtime security scanner was available.
- Historical Git history was not used to determine whether secrets were ever committed; only the current tracked-state and working tree were reviewed.
- Third-party CDN availability (for example Chart.js) was not assessed.

## 3. Architecture Assessment

| Component | Observed configuration | Assessment |
|---|---|---|
| Laravel | PHP-FPM on port 9000 behind Nginx | Internally structured, but source bind mounts and root execution weaken isolation |
| Nginx | Published on host port 8080 | HTTP-only application edge; no explicit security headers |
| FastAPI | Internal port 8000, no external Compose publish | Internal exposure only in the documented Compose topology |
| MySQL | MySQL 8.4 internal network; no published port | Good network isolation, but secrets are broad and TLS is not configured |
| Frontend | Vite development server published on port 5173 | Not acceptable for production |
| Traefik/Coolify | No labels or deploy-specific routing config | Compose is not integrated with the stated public proxy model |
| Cloudflared | Optional `latest` image profile | Optional alternative tunnel path, not currently the primary architecture |

## 4. Confirmed and Potential Findings

### F-HIGH-01 - Production secrets are stored in the Docker environment file

- **Affected files/lines:** `.env.docker:1-23`
- **Status:** Confirmed local secret exposure risk
- **Description:** The deployment environment file contains real-looking values for `APP_KEY`, database credentials, root password, and the SUS administrator password. The Compose file loads this file through `env_file`.
- **Technical explanation:** `.env.docker` is ignored by Git but is still present in the working tree and could be copied, backed up, leaked in support bundles, or accidentally included in a deployment artifact.
- **Impact:** An unauthorized person obtaining the file may forge Laravel cookies/data, access MySQL, or enter the SUS administrator area.
- **Verification:** `docker compose config` renders the secret values into resolved service configuration.
- **Remediation:** Rotate every value, move secrets to Coolify secrets or Docker secrets, remove `.env.docker` from the VPS deployment workspace, and restrict backups. Keep only a redacted `.env.docker.example`.
- **Priority:** Immediate, before deployment.

### F-HIGH-02 - Shared administrator password has weak abuse resistance

- **Affected files/lines:** `laravel_app/routes/web.php:24-27`, `laravel_app/app/Http/Controllers/SusController.php:75-95`, `laravel_app/app/Http/Middleware/SusAdminMiddleware.php:11-18`
- **Status:** Confirmed
- **Description:** The SUS administration area uses one static plaintext password from an environment variable. Login is not throttled and the password check is not followed by session regeneration.
- **Technical explanation:** A POST to `/admin/sus/login` can be retried indefinitely. Laravel's existing session ID is retained after privilege elevation, and the system does not use hashed credentials or per-user account controls.
- **Impact:** Brute-force or credential stuffing, session fixation, and unauthorized access to survey responses.
- **Verification:** POST repeatedly to the login route and inspect that no framework limiter is attached in the route or middleware.
- **Remediation:** Replace shared-password auth with Laravel authentication and strong password hashing, enforce rate limiting and lockout, regenerate the session after login, add MFA for administrator access, and restrict the admin route behind VPN or IP allowlisting where feasible.
- **Priority:** Immediate.

### F-HIGH-03 - Vite development server is published in the production Compose topology

- **Affected files/lines:** `docker-compose.yml:86-95`, `laravel_app/Dockerfile.frontend:1-6`
- **Status:** Confirmed
- **Description:** The `frontend` service runs `npm run dev -- --host 0.0.0.0` and publishes host port 5173.
- **Technical explanation:** This starts Vite's development server rather than a static/production frontend. The host bind makes the service available beyond the Docker network.
- **Impact:** Source maps, development endpoints, HMR, and host filesystem information may be exposed; remote development features increase attack surface.
- **Verification:** Compose resolves host port `5173:5173`; the container command is the Vite development server.
- **Remediation:** Remove or profile the frontend service from production. Build assets in the Laravel image and serve `/public/build` through Nginx. Do not publish port 5173.
- **Priority:** Immediate.

### F-HIGH-04 - HTTPS session cookie hardening is not configured

- **Affected files/lines:** `laravel_app/config/session.php:168-202`, `.env.docker:1-23`
- **Status:** Confirmed configuration gap
- **Description:** `SESSION_SECURE_COOKIE` and related production values are absent. Laravel's `secure` setting is therefore not explicitly enabled.
- **Technical explanation:** If HTTP cookies are served or a request falls back to HTTP, the session cookie may be sent without the `Secure` attribute. The environment uses `http://localhost:8080`, and no HTTPS cookie setting is defined.
- **Impact:** Session disclosure on accidental HTTP or network interception; reduced transport security.
- **Verification:** Run an HTTPS login and inspect `Set-Cookie` for `Secure; HttpOnly; SameSite=Lax` or a stricter policy.
- **Remediation:** Set `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `APP_URL=https://<production-domain>`, and enforce HTTPS at the proxy.
- **Priority:** Immediate.

### F-HIGH-05 - Application source is bind-mounted into writable containers

- **Affected files/lines:** `docker-compose.yml:30-44`
- **Status:** Confirmed
- **Description:** The Laravel container bind-mounts the repository root at `/var/www/html` and overlays named volumes for vendor, storage, cache, and build directories.
- **Technical explanation:** Application compromise can modify host-visible source files, and writable storage/cache are not isolated using least-privilege volumes.
- **Impact:** Container escape or host compromise can affect source integrity and persistent application data.
- **Verification:** Compose displays a bind mount for `./laravel_app:/var/www/html` without `ro`.
- **Remediation:** Copy source into the image and mount only runtime storage volumes. Mark read-only data mounts and public assets read-only where possible.
- **Priority:** Immediate.

### F-MEDIUM-01 - FastAPI inference endpoints lack authentication and abuse controls

- **Affected files/lines:** `ml_service/app.py:11-61`, `ml_service/Dockerfile:1-12`
- **Status:** Confirmed
- **Description:** FastAPI allows wildcard CORS, has no API authentication, and no application rate limit. `/routes`, `/model-info`, `/analytics`, and `/predict` are callable.
- **Technical explanation:** The service is internal under the Compose network, so no host port is published, but any compromised Laravel/container or same-network workload can call it. Wildcard CORS does not itself authenticate browser or non-browser clients.
- **Impact:** Unauthorized inference, model/catalog metadata disclosure, resource abuse, data extraction, or lateral movement.
- **Verification:** Send HTTP requests to `/routes`, `/model-info`, `/analytics`, and `/predict` directly in the Compose network; all should respond without credentials.
- **Remediation:** Add service-to-service authentication or mutual TLS, default-deny CORS, allow only the Laravel origin, implement per-client rate limits, and expose only required endpoints. Keep FastAPI on an isolated network and remove `/analytics` if it is unnecessary publicly.
- **Priority:** Before public exposure.

### F-MEDIUM-02 - Containers run with default elevated privileges

- **Affected files/lines:** `laravel_app/Dockerfile:1-25`, `ml_service/Dockerfile:1-12`, `laravel_app/Dockerfile.frontend:1-6`
- **Status:** Confirmed
- **Description:** No `USER` instruction or explicit capability/read-only policy exists. PHP-FPM, Python, and Node are built and started as their default runtime users.
- **Technical explanation:** The Dockerfiles include package-building operations and processes as root. Laravel explicitly `chown`s storage as `www-data`, but PHP-FPM's master process can still run as root.
- **Impact:** Container compromise has greater privileges and a wider blast radius.
- **Remediation:** Run Nginx, PHP-FPM workers, FastAPI, and Node with dedicated non-root users; drop Linux capabilities; set read-only root filesystems where compatible; use `no-new-privileges`.
- **Priority:** High.

### F-MEDIUM-03 - Secret environment variables are shared beyond required containers

- **Affected files/lines:** `docker-compose.yml:49-64`
- **Status:** Potential confirmed configuration weakness
- **Description:** MySQL loads the whole `.env.docker` env file, which includes Laravel and SUS secrets as well as MySQL variables.
- **Technical explanation:** Compose `env_file` injects every key into the MySQL container, broadening secret exposure if that container is compromised.
- **Remediation:** Use separate environment files or Coolify secrets for Laravel and MySQL; pass only `MYSQL_DATABASE`, `MYSQL_USER`, and `MYSQL_PASSWORD` to MySQL and only app-specific values to Laravel.
- **Priority:** High.

### F-MEDIUM-04 - Docker Compose is not explicitly integrated with Traefik/Coolify

- **Affected files/lines:** `docker-compose.yml:1-120`
- **Status:** Potential deployment incompatibility
- **Description:** No Traefik labels or Coolify routing metadata are present. Nginx publishes `8080`, Frontend publishes `5173`, and `APP_URL` is `http://localhost:8080`.
- **Technical explanation:** Coolify can deploy Compose, but the application edge must be exposed only through a routable service and Traefik labels/network attachment must match the chosen Coolify model.
- **Impact:** Public requests may be routed incorrectly, reach development ports, or remain HTTP instead of HTTPS.
- **Remediation:** Use Coolify domain configuration and Traefik labels, attach the Nginx service to the shared Traefik network, expose only Nginx internally, set the production domain in `APP_URL`, and remove host-published ports.
- **Priority:** Before deployment.

### F-MEDIUM-05 - Nginx lacks explicit security response headers

- **Affected files/lines:** `laravel_app/docker/nginx/default.conf:1-23`
- **Status:** Confirmed
- **Description:** The Nginx configuration does not set HSTS, CSP, `X-Content-Type-Options`, `Referrer-Policy`, or `Permissions-Policy`.
- **Technical explanation:** Laravel response middleware may add some defaults, but no defense-in-depth proxy headers are configured.
- **Impact:** Increased risk of MIME sniffing, cross-origin abuse, insecure third-party resource loading, and mixed-content downgrade.
- **Remediation:** Configure strict HSTS, CSP with Chart.js and CDN allowances only if required, frame protection, nosniff, Referrer-Policy, and Permissions-Policy at Traefik/Nginx.
- **Priority:** Standard hardening.

### F-MEDIUM-06 - Forwarded protocol and host handling may trust unverified client input

- **Affected files/lines:** `laravel_app/app/Http/Middleware/DynamicPublicUrlMiddleware.php:11-29`
- **Status:** Potential
- **Description:** The middleware uses `X-Forwarded-Proto` and `request->getHost()` directly to construct Laravel's root URL and scheme.
- **Technical explanation:** If Traefik does not overwrite forwarded headers or Laravel does not trust the correct proxy list, attacker-controlled headers could affect absolute URL generation and cached responses.
- **Impact:** Host/protocol poisoning, incorrect password-reset links, redirect or cache manipulation.
- **Remediation:** Remove custom URL forcing and configure Laravel trusted proxies/proxy host handling, or explicitly trust only Traefik and set the canonical production URL.
- **Priority:** Before HTTPS launch.

### F-MEDIUM-07 - Public routes lack application abuse/rate limits

- **Affected files/lines:** `laravel_app/routes/web.php:12-27`, `laravel_app/bootstrap/app.php:14-20`
- **Status:** Confirmed
- **Description:** No route-level or global throttle limiter is configured. Laravel auth throttle settings in `config/auth.php` do not protect this custom login.
- **Technical explanation:** Public prediction and survey submissions can be repeatedly invoked. FastAPI calls and database writes can consume CPU and storage.
- **Impact:** Brute force, automated spam, database growth, and denial of service.
- **Remediation:** Add Laravel named limiters and throttle POST/GET endpoints appropriately at the route and Traefik layers.
- **Priority:** Before public launch.

### F-MEDIUM-08 - Database transport encryption is not configured

- **Affected files/lines:** `laravel_app/config/database.php:54-61`, `.env.docker:8-19`
- **Status:** Potential
- **Description:** MySQL uses the Docker network and the config does not set an SSL CA. Inter-container traffic is plaintext unless Docker or host-level encryption provides it.
- **Technical explanation:** The database is isolated inside the Compose network, but a container/network compromise may observe or modify traffic.
- **Remediation:** Use network isolation and least-privilege users. Add MySQL TLS if certificates can be securely managed and verify certificate validation in PDO.
- **Priority:** Standard hardening.

### F-MEDIUM-09 - No backup or restore procedure is present

- **Affected files/lines:** `docker-compose.yml:52-55`; no repository backup configuration found
- **Status:** Confirmed gap
- **Description:** `mysql_data` is a named volume, but no backup job, encryption, retention policy, or restore runbook is included.
- **Technical explanation:** Container recreation or volume loss can result in loss of predictions, SUS responses, sessions, and cache data.
- **Remediation:** Implement encrypted, encrypted-at-rest off-host backups, key rotation, retention, monitoring, and periodic restore tests.
- **Priority:** Before production data is considered authoritative.

### F-MEDIUM-10 - Model artifact integrity is not verified

- **Affected files/lines:** `ml_service/predictor.py:14-26`, `ml_service/models/best_model.joblib`
- **Status:** Confirmed supply-chain weakness
- **Description:** `joblib.load` deserializes a model artifact from the image without a repository-provided checksum or signature.
- **Technical explanation:** Compromised build pipelines or writable image layers could replace the artifact and execute malicious deserialization code.
- **Remediation:** Generate and verify SHA-256 digest in a release manifest, sign artifacts, use an immutable read-only mount, and restrict build/write access.
- **Priority:** Before model updates or public launch.

### F-LOW-01 - Unpinned and mutable dependency/image versions

- **Affected files/lines:** `docker-compose.yml:3,44,105`, `laravel_app/Dockerfile:1,8`, `ml_service/Dockerfile:1`, `requirements.txt:1-8`
- **Status:** Confirmed
- **Description:** `cloudflared:latest` is mutable; Docker base tags are floating tags rather than immutable digests; and root Python requirements do not pin versions.
- **Technical explanation:** A future image or package update can introduce breaking behavior or a vulnerability without a manifest change.
- **Remediation:** Pin base and application images by digest, pin Python dependencies with hashes, keep lockfiles immutable, and test upgrades.
- **Priority:** Standard supply-chain hardening.

### F-LOW-02 - Container availability controls are incomplete

- **Affected files/lines:** `docker-compose.yml:1-120`
- **Status:** Confirmed
- **Description:** No CPU/memory limits or restart policies are present for Laravel, MySQL, ML, or Nginx.
- **Technical explanation:** Resource exhaustion or container crashes can affect availability.
- **Remediation:** Add bounded memory/CPU reservations, restart policies, and monitoring; preserve Coolify health checks.
- **Priority:** Standard hardening.

## 5. Controls Verified as Present

- Laravel web routes use framework middleware and CSRF-protected Blade forms; POST routes for prediction and SUS have `@csrf`.
- Blade forms and output use escaping conventions; no direct `{!!` usage was found in the audited application views.
- Route SQL data access uses parameterized query-builder calls in the reviewed controller/service paths.
- Input validation covers SUS scores, prediction ranges, journey parameters, and nearby-transit query parameters.
- Docker Compose does not publish MySQL port 3306 or FastAPI port 8000.
- `APP_DEBUG=false` is set in the Docker environment.
- The repository root `.gitignore` and `.dockerignore` exclude environment and local credential files.
- `pip-audit` found no known vulnerabilities in `ml_service/requirements.txt`.

## 6. Deployment Readiness

**NOT READY.** No deployment should expose the application to the public internet until F-HIGH-01 through F-HIGH-05 are remediated, Traefik/HTTPS routing is validated, and F-MEDIUM-01 and F-MEDIUM-07 are addressed.

## 7. Residual Risk Statement

This static audit does not prove absence of vulnerabilities. Live-host testing, dependency advisory refreshes, container image scanning, TLS header verification, and penetration testing are still required after remediation.

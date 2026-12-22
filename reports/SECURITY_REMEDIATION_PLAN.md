# Security Remediation Plan

> **Document status:** Remediation plan authored for the original pre-deployment
> findings. Completed Phase 1 and Phase 2 changes should be read together with
> [PHASE_2_REMEDIATION_REPORT.md](PHASE_2_REMEDIATION_REPORT.md). Some checklist
> items below remain manual production tasks rather than repository changes.

## Priority 0 - Stop deployment

### T0-01 Rotate and externalize secrets

- **Findings:** F-HIGH-01
- **Actions:**
  - Generate a new Laravel `APP_KEY`.
  - Generate unique database application, database root, and SUS administrator secrets.
  - Store secrets in Coolify or an external secret manager.
  - Remove real credentials from `.env.docker`; retain placeholders only.
  - Revoke/rotate credentials that may already have been used or shared.
- **Verification:** Compose and runtime logs contain no secret values; no secret appears in image layers or deployed configuration export.

### T0-02 Replace shared SUS administrator authentication

- **Findings:** F-HIGH-02
- **Actions:**
  - Implement Laravel authentication or a dedicated identity provider.
  - Hash passwords with Laravel's configured password hasher.
  - Add login throttling and lockout.
  - Regenerate the session after authentication.
  - Consider MFA, VPN, or IP allowlisting for `/admin/sus`.
- **Verification:** Five invalid attempts trigger a delay/lockout; valid login rotates the session ID; logout revokes admin state.

### T0-03 Remove the Vite development server from production

- **Findings:** F-HIGH-03
- **Actions:**
  - Remove `frontend` from the production Compose profile.
  - Keep asset compilation in the Laravel Docker build stage.
  - Serve built assets only through Nginx.
  - Remove public port 5173.
- **Verification:** Port 5173 is closed externally and no Vite process appears in the production container list.

### T0-04 Configure secure Laravel sessions and canonical HTTPS

- **Findings:** F-HIGH-04
- **Actions:**
  - Set `APP_URL=https://<canonical-domain>`.
  - Set `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`.
  - Set `SESSION_LIFETIME` to a least-risk value.
  - Enable `expire_on_close` for the admin session if appropriate.
- **Verification:** Inspect login `Set-Cookie` for `Secure`, `HttpOnly`, and `SameSite`.

### T0-05 Replace source bind mounts

- **Findings:** F-HIGH-05
- **Actions:**
  - Copy Laravel source into the image and remove `./laravel_app:/var/www/html`.
  - Mount only named volumes for storage and cache.
  - Use read-only mounts for reference data.
  - Rebuild assets in CI before deployment.
- **Verification:** Container files are not host-writable; source changes outside image rebuild do not affect runtime.

## Priority 1 - Public-edge and service isolation

### T1-01 Correct Traefik/Coolify routing

- **Findings:** F-MEDIUM-04
- **Actions:**
  - Attach Nginx to Coolify's shared Traefik network.
  - Configure domain routing and automatic HTTPS.
  - Remove host `ports` mappings for Nginx and frontend.
  - Keep MySQL and FastAPI internal-only.
  - Set explicit Traefik HTTP-to-HTTPS redirect and HSTS.
- **Verification:** DNS resolves only the VPS; HTTP redirects to HTTPS; Nginx is reachable only through the proxy; port 3306 and 8000 are closed externally.

### T1-02 Harden FastAPI

- **Findings:** F-MEDIUM-01
- **Actions:**
  - Add service-to-service authentication or mutual TLS.
  - Default-deny CORS and allow only the Laravel/Nginx origin.
  - Add FastAPI rate limits.
  - Add request size limits and strict route allowlists.
  - Remove or restrict `/analytics` if browser-facing access is unnecessary.
- **Verification:** Direct unauthenticated requests fail or are rejected; Laravel succeeds only with service credentials; cross-origin browser requests are denied.

### T1-03 Add rate limiting

- **Findings:** F-MEDIUM-07
- **Actions:**
  - Throttle SUS submit and admin login routes.
  - Throttle prediction and demand endpoints.
  - Add Traefik rate limits for external burst protection.
- **Verification:** A controlled burst produces `429` responses and does not create duplicate database records or consume model capacity.

### T1-04 Configure forwarded headers safely

- **Findings:** F-MEDIUM-06
- **Actions:**
  - Remove or narrowly scope `DynamicPublicUrlMiddleware`.
  - Configure Laravel's trusted proxy model to trust only Traefik.
  - Set canonical `APP_URL`.
- **Verification:** Injected `X-Forwarded-Host` or `X-Forwarded-Proto` values cannot change the canonical scheme/host.

### T1-05 Add proxy security headers

- **Findings:** F-MEDIUM-05
- **Actions:**
  - HSTS with a staged max-age.
  - CSP tuned for the application's own scripts, styles, Leaflet, and Chart.js.
  - `X-Content-Type-Options: nosniff`.
  - `X-Frame-Options: DENY` or CSP `frame-ancestors 'none'`.
  - Referrer-Policy and Permissions-Policy.
- **Verification:** HTTPS response headers match the approved policy and an automated browser scan reports no mixed content.

## Priority 2 - Container, database, and supply chain

### T2-01 Run containers as non-root

- **Findings:** F-MEDIUM-02
- **Actions:**
  - Add dedicated users to Laravel, FastAPI, Nginx, and frontend images.
  - Drop unnecessary capabilities and add `no-new-privileges`.
  - Use read-only container root filesystems where application writes are isolated.
- **Verification:** `docker inspect` and `docker exec id` show non-root users; runtime application tests still pass.

### T2-02 Separate secrets by service

- **Findings:** F-MEDIUM-03
- **Actions:**
  - Do not load `.env.docker` into MySQL.
  - Pass only required MySQL variables.
  - Use separate Laravel and MySQL secrets.
- **Verification:** Inspect MySQL environment: it contains no `APP_KEY`, Laravel database password is the only needed DB credential, and no SUS password.

### T2-03 Restrict MySQL privileges and transport

- **Findings:** F-MEDIUM-08
- **Actions:**
  - Verify application database user cannot grant privileges or access other databases.
  - Do not use the MySQL root account for Laravel.
  - Add MySQL TLS where certificate management is feasible.
- **Verification:** Query grants; test that the app user cannot `CREATE USER`, cannot access unrelated schemas, and TLS status is expected.

### T2-04 Back up MySQL and storage

- **Findings:** F-MEDIUM-09
- **Actions:**
  - Implement encrypted off-host MySQL dumps.
  - Back up persistent Laravel storage and configuration.
  - Set retention and deletion policy.
  - Document and test restore.
- **Verification:** A restore in an isolated environment recovers schema and representative data within the recovery objective.

### T2-05 Verify model artifacts

- **Findings:** F-MEDIUM-10
- **Actions:**
  - Publish signed model release metadata with SHA-256.
  - Verify digest before startup.
  - Mount model data read-only.
  - Restrict CI and image registry permissions.
- **Verification:** Replacing the model without updating its approved digest prevents startup.

### T2-06 Pin dependencies and images

- **Findings:** F-LOW-01
- **Actions:**
  - Pin image digests.
  - Replace `latest`.
  - Pin and hash Python dependencies.
  - Keep Composer and npm lockfiles in CI.
  - Enable Dependabot/Renovate and weekly rebuilds.
- **Verification:** Repeated production build resolves the same dependencies and image digest.

### T2-07 Add resource and restart controls

- **Findings:** F-LOW-02
- **Actions:**
  - Add restart policies and resource limits.
  - Configure Coolify monitoring and container health alerts.
- **Verification:** Simulated process crash restarts the service; memory limit does not allow host exhaustion.

## Dependency verification criteria

- Run Composer audit again using a host or container with network access.
- Run `npm audit --package-lock-only --omit=dev`.
- Run `pip-audit -r ml_service/requirements.txt` and audit root requirements.
- Scan built images with Trivy or equivalent and require no unresolved critical/high findings.
- Rebuild on Debian 13-compatible runtimes and record exact versions.

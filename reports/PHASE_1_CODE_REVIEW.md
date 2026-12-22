# Phase 1 Code Review

**Review date:** 2026-12-22
**Scope:** Actual Git diff and current implementation for F-HIGH-01 through F-HIGH-05
**Source modification:** None
**Git history:** Not inspected

## Final Verdict

**NEEDS CORRECTION**

Phase 1 has valid security improvements, but local development Compose currently
fails to render and two production HTTPS exposure details still need operator-safe
configuration.

## Finding Summary

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟠 HIGH | docker-compose.yml; docker-compose.override.yml | 29-38; 7-17 | Bare development Compose does not load required interpolation variables, breaking the documented local workflow | 10/10 |
| 2 | 🟡 MEDIUM | docker-compose.yml; laravel_app/config/session.php | 7-8; 172 | Production HTTP exposure and Secure-cookie default remain unsafe until deployment variables are supplied | 9/10 |
| 3 | 🟡 MEDIUM | laravel_app/bootstrap/app.php | 16-24 | Trusted proxy behavior is explicit but wildcard or incorrect operator configuration can broaden trust | 7/10 |
| 4 | ⚪ LOW | laravel_app/Dockerfile | 8-25; 31-39 | PHP-FPM and build processes start from root and no runtime non-root user is set | 9/10 |
| 5 | ⚪ LOW | laravel_app/tests/Feature/SusAdminAuthenticationTest.php | 4-5 | An unused import remains in the SUS test file | 10/10 |

## F1-01 - Bare development Compose fails required interpolation

- **Severity:** HIGH
- **Affected files and lines:**
  - `docker-compose.yml:29-38`
  - `docker-compose.override.yml:7-17`
- **Evidence:** The base Compose file defines required interpolation variables
  for `APP_KEY`, `MYSQL_PASSWORD`, and `MYSQL_ROOT_PASSWORD`. The default
  `docker-compose.override.yml` supplies `.env.docker` through `env_file`, but
  Compose interpolation occurs before service `env_file` values are applied.
- **Verification:** Running `docker compose config` with no shell/project
  variables returned errors for the three required variables. This is confirmed
  static behavior.
- **Impact:** The documented local development setup and `docker compose up`
  workflow fail even though `.env.docker` contains development values.
- **Regression risk:** Existing users following `DOCKER_SETUP.md` cannot start
  the stack.
- **Recommended action:** Make development interpolation source
  `.env.docker` explicitly or remove required interpolation syntax from
  development runtime and provide an environment-specific Compose file.
- **Status:** Open

## F1-02 - Production HTTP and secure-cookie default

- **Severity:** MEDIUM
- **Affected files and lines:**
  - `docker-compose.yml:7-8`
  - `docker-compose.yml:43`
  - `laravel_app/config/session.php:172`
- **Evidence:** Production Compose publishes Nginx on host port 8080 over HTTP.
  `SESSION_SECURE_COOKIE` defaults to `false`, and Laravel uses that value for
  the session-cookie Secure flag.
- **Verification:** Resolved production configuration showed port `8080:80`
  and `SESSION_SECURE_COOKIE=false` when no deployment override was supplied.
- **Impact:** If a deployment is reached directly over HTTP, the SUS session
  cookie can be sent without `Secure`.
- **Recommended action:** Default production secure cookies to true or prevent
  HTTP fallback by default. Do not publish host port 8080 for a Traefik/Coolify
  deployment; expose Nginx internally and require HTTPS. Keep a separate local
  override that sets HTTP development behavior explicitly.
- **Status:** Open

## F1-03 - Trusted proxy configuration can become overly broad

- **Severity:** MEDIUM
- **Affected files and lines:**
  - `laravel_app/bootstrap/app.php:16-24`
  - `.env.production.example:6`
- **Evidence:** Laravel trusts only addresses parsed from `TRUSTED_PROXIES`.
  It does not appear to validate a wildcard or unsafe operator value. No
  arbitrary forwarded headers are trusted when the variable is empty.
- **Impact:** If an operator accidentally sets `TRUSTED_PROXIES=*` or an
  overbroad CIDR, any client could influence forwarded scheme and host metadata.
- **Recommended action:** Validate and document exact Traefik/Coolify proxy
  IP/CIDR values. Reject wildcard and wildcard-CIDR values in deployment
  automation. Prefer a fixed proxy allowlist.
- **Status:** Potential risk

## F1-04 - Containers retain root runtime processes

- **Severity:** LOW
- **Affected files and lines:**
  - `laravel_app/Dockerfile:8-25`
  - `laravel_app/Dockerfile:31-39`
- **Evidence:** The PHP-FPM image has no `USER` instruction. The entrypoint
  runs migrations and seed operations as the container startup user and then
  starts `php-fpm`; storage is chowned to `www-data`.
- **Impact:** Container compromise could have root privileges in the Laravel
  container.
- **Recommended action:** Set a dedicated non-root runtime where compatible,
  or document the remaining root startup boundary and drop capabilities after
  initialization.
- **Status:** Outside the original five finding remediations, but should be
  addressed in a later container-hardening phase.

## F1-05 - Unused test import

- **Severity:** LOW
- **Affected file and lines:**
  - `laravel_app/tests/Feature/SusAdminAuthenticationTest.php:4-5`
- **Evidence:** `Illuminate\Support\Facades\RateLimiter` is imported but not
  used.
- **Impact:** No runtime impact.
- **Recommended action:** Remove in a cleanup-only pass.
- **Status:** Open

## SUS Authentication Review

- **Hash verification:** `Hash::check` is implemented in
  `laravel_app/app/Http/Controllers/SusController.php:80-84`.
- **Missing hash:** Missing or empty hash configuration rejects login.
- **Session regeneration:** Successful login calls
  `$request->session()->regenerate()` before setting the admin flag at
  `SusController.php:85-87`.
- **Logout:** Logout invalidates the session and regenerates the CSRF token at
  `SusController.php:90-95`.
- **Route throttling:** `/admin/sus/login` has `throttle:5,1` at
  `laravel_app/routes/web.php:24-27`.
- **Protected results:** `/admin/sus` remains protected by `sus.admin` at
  `laravel_app/routes/web.php:27`.
- **Middleware:** `SusAdminMiddleware` fails closed when the session flag is not
  true at `laravel_app/app/Http/Middleware/SusAdminMiddleware.php:11-18`.
- **Automated tests:** Six SUS tests cover unauthorized access, invalid
  credentials, session regeneration, logout, throttling, and missing hash
  configuration.
- **Potential inconsistency:** Logout is not protected by `sus.admin`, but it
  safely invalidates whatever session it receives and does not expose results.
- **No bypass found:** No plaintext password fallback or alternate admin results
  route was identified.

## Docker Compose Review

- **Production Vite:** The frontend service is absent from
  `docker-compose.yml:100-108` after the diff.
- **Development Vite:** The override keeps Vite and port 5173 in
  `docker-compose.override.yml:18-25`.
- **Production application bind mounts:** No Laravel source or processed-data
  bind mounts exist in `docker-compose.yml:53-57`.
- **Development bind mounts:** Source mounts exist only in
  `docker-compose.override.yml:3-15`.
- **MySQL variables:** `docker-compose.yml:67-72` passes only
  `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`, and
  `MYSQL_ROOT_PASSWORD`.
- **Required secrets:** `APP_KEY`, `MYSQL_PASSWORD`, and
  `MYSQL_ROOT_PASSWORD` use Compose interpolation and fail resolution when
  missing.
- **SUS hash:** `SUS_ADMIN_PASSWORD_HASH` defaults to empty. Missing hash
  causes login failure rather than plaintext fallback.
- **MySQL isolation:** No MySQL host port is published.
- **FastAPI isolation:** Only `expose: 8000` is used.
- **Deployment caveat:** Bare `docker compose up` automatically applies
  `docker-compose.override.yml`, so it is not enough to assume production safety
  based on `docker-compose.yml` alone.

## Dockerfile Review

- **Laravel assets:** `laravel_app/Dockerfile:1-6` builds assets with npm
  `ci` and `npm run build`.
- **Laravel source/dependencies:** `laravel_app/Dockerfile:29-39` copies
  application source and analytics data, installs Composer dependencies, and
  copies compiled assets into `/var/www/html/public/build`.
- **Nginx assets:** `laravel_app/Dockerfile.nginx:1-11` performs an independent
  asset build and copies public files plus `/app/public/build` into the Nginx
  image.
- **CSV paths:** Laravel copies model-ready and hourly-observed CSVs to
  `/var/www/data/processed`, preserving `base_path('../data/processed')`
  resolution.
- **Route reference paths:** Route reference CSVs are copied to
  `/var/www/data/reference`.
- **Entrypoint permissions:** Storage and bootstrap cache directories are
  created and chowned to `www-data` in both Dockerfile and entrypoint.
- **Runtime dependency:** A live build was not run; no claim is made that npm,
  Composer, or both asset builds complete successfully.
- **Build context:** `.dockerignore` excludes environment files, vendor,
  node_modules, public hot/build source, raw data, and large datasets.
- **Build context concern:** Processed data allowlisting includes exactly the
  model-ready and hourly-observed CSV files needed by the application.

## Laravel Production Configuration

- **Secure cookies:** Local default is false. Production example sets true.
- **HttpOnly and SameSite:** Production example sets true and lax.
- **Canonical URL:** Production example sets `APP_URL` as a placeholder domain.
- **Trusted proxies:** Default is empty and no custom URL middleware is
  registered.
- **Arbitrary forwarding:** The old `DynamicPublicUrlMiddleware` remains in the
  repository but is not registered in `bootstrap/app.php`.
- **Local HTTP:** Session secure default false preserves local HTTP unless
  `.env` explicitly enables secure cookies.
- **Regression risk:** Bare development Compose is currently broken by required
  interpolation, as documented in F1-01.

## Secret Handling

- `.env.docker.example` is tracked and contains placeholders.
- `.env.production.example` and `.env.mysql.example` are untracked but ignored
  by the repository ignore rules.
- `.env.docker` and `laravel_app/.env` are ignored.
- Root and Laravel Docker ignore files exclude environment files.
- No real secret values were reproduced in this review.
- The current Git status shows no tracked populated environment file.
- Git history was not inspected, so this is not a claim that secrets were never
  committed historically.

## Regression Risks

1. **Development startup:** Confirmed broken by bare Compose interpolation.
2. **Production asset serving:** Requires live build/runtime verification; static
   Dockerfile structure is coherent.
3. **Laravel data paths:** Dockerfile copies both processed CSV files needed by
   existing services.
4. **MySQL persistence:** Named volume remains unchanged.
5. **Laravel migrations/seeding:** Entrypoint behavior is unchanged.
6. **Nginx PHP routing:** Existing FastCGI route remains unchanged.
7. **SUS results:** Session flag and middleware remain backward-compatible.
8. **Vite development:** Override preserves Vite and source mounts only for
   explicit/default local Compose use.

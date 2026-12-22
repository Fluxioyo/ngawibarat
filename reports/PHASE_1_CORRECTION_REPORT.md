# Phase 1 Correction Report

**Date:** 2026-12-22
**Scope:** F1-01 through F1-05 only
**Final verdict:** **CORRECTIONS PASSED**

## F1-01 - Development Compose interpolation

### Changes

- Development uses `--env-file .env.docker` before Compose interpolation.
- Base Compose no longer relies on service-level `env_file` for required
  interpolation values.
- Development fallback values are scoped to `docker-compose.override.yml`.
- Production validation is separated into `docker-compose.production.yml`.

### Result

The documented development command rendered successfully with
`docker compose --env-file .env.docker config`.

The production overlay requires `APP_KEY`, `APP_URL`, `MYSQL_PASSWORD`,
`MYSQL_ROOT_PASSWORD`, and `SUS_ADMIN_PASSWORD_HASH`.

## F1-02 - Production HTTP exposure and secure cookies

### Changes

- Removed host port 8080 from the base production Compose file.
- Added internal `expose: ["80"]` to Nginx.
- Development override adds host port 8080.
- Base secure-cookie default is true.
- Development override explicitly sets secure cookies to false.

### Result

The production resolved configuration has no host port mappings and no frontend
service. Nginx remains available internally on port 80.

Development resolves host port 8080 and port 5173 only through the override.

## F1-03 - Trusted proxy validation

### Changes

- Added `laravel_app/app/Support/TrustedProxyValidator.php`.
- Empty configuration remains allowed.
- Exact IPv4/IPv6 addresses are accepted.
- Valid IPv4/IPv6 CIDRs are accepted within bounded prefix limits.
- `*` and invalid or overbroad CIDRs raise clear `InvalidArgumentException`
  messages.
- Laravel only calls trusted-proxy configuration when validation returns entries.

### Result

Unit tests passed for empty configuration, exact IP, valid CIDR, wildcard,
invalid CIDR, and overbroad CIDR.

## F1-04 - Root startup behavior

The Laravel PHP-FPM container currently starts with the Dockerfile default user
and does not set a runtime `USER`. The entrypoint runs as the container startup
user, creates storage directories, changes storage/bootstrap ownership to
`www-data`, runs migrations and seed operations, then starts `php-fpm`.

This is documented but intentionally not changed in this pass because changing
PHP-FPM runtime identity can break sockets, volumes, and migrations.

### Follow-up recommendation

In a later hardening phase:

1. Use a dedicated non-root application UID/GID.
2. Run migrations through an isolated deployment or init container.
3. Drop unnecessary Linux capabilities.
4. Add `no-new-privileges`.
5. Use read-only image filesystems with explicit writable storage volumes.
6. Verify PHP-FPM worker sockets and all Laravel writable directories.

## F1-05 - SUS test cleanup

Removed the unused `Illuminate\Support\Facades\RateLimiter` import from the SUS
authentication test.

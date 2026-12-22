# Phase 1 Manual Deployment Actions

## Before deploying

Do not use the redacted example values as production credentials.

## 1. Generate and rotate secrets

Rotate or create:

- A new Laravel `APP_KEY`.
- A unique MySQL application password.
- A unique MySQL root password.
- A unique SUS administrator password.

Store values in Coolify's secret/environment configuration rather than in Git,
the image, or Compose source.

Do not rotate `APP_KEY` automatically or change it while existing encrypted
sessions/data depend on it.

## 2. Generate the SUS password hash

Generate a Laravel-supported password hash locally or in an isolated container.
Provision only `SUS_ADMIN_PASSWORD_HASH`, never the plaintext password.

One safe pattern is to generate the hash in Laravel Tinker from an interactive
terminal where the password is entered outside a command line argument. Use the
result as a Coolify secret.

Also configure:

- Login attempt throttling.
- MFA or VPN/IP restriction if possible.
- Dedicated identity or SSO for long-term administration.

## 3. Configure production Compose

Set these Coolify environment variables:

- `APP_KEY`
- `APP_URL`
- `APP_ENV=production`
- `APP_DEBUG=false`
- `MYSQL_DATABASE`
- `MYSQL_USER`
- `MYSQL_PASSWORD`
- `MYSQL_ROOT_PASSWORD`
- `SUS_ADMIN_PASSWORD_HASH`
- `SESSION_SECURE_COOKIE=true`
- `SESSION_HTTP_ONLY=true`
- `SESSION_SAME_SITE=lax`
- `AI_SERVICE_URL=http://ml_service:8000`

Deploy production with:

```text
docker compose -f docker-compose.yml up -d --build
```

Do not add `docker-compose.override.yml` to the production command.

## 4. Configure Coolify and Traefik

- Register the canonical domain.
- Route only Nginx's container port 80 through Traefik.
- Configure automatic HTTPS and HTTP-to-HTTPS redirect.
- Do not publish Nginx host port 8080 when using a Coolify Traefik route.
- Do not publish MySQL or FastAPI ports.
- Do not publish port 5173.
- Attach Nginx only to the Traefik-facing network.
- Set `APP_URL=https://<canonical-domain>`.

## 5. Configure trusted proxies

Set `TRUSTED_PROXIES` to the exact proxy addresses or CIDRs that Coolify/Traefik
uses. Do not set a wildcard.

If the exact proxy network is unknown, leave it unset initially and diagnose
the canonical URL under Traefik. Do not set the application to trust arbitrary
source IPs.

## 6. Verify HTTPS and cookies

After deployment:

- Request the canonical domain over HTTP and confirm redirect to HTTPS.
- Request `/admin/sus/login` and inspect `Set-Cookie`.
- Confirm the session cookie includes `Secure`, `HttpOnly`, and `SameSite=Lax`
  or a stricter approved policy.
- Confirm login links and redirects use HTTPS.
- Confirm `X-Forwarded-Host` and `X-Forwarded-Proto` cannot override a
  canonical domain not authorized by `TRUSTED_PROXIES`.

## 7. Verify the production build

- Build and start the production Compose stack.
- Confirm the Laravel container starts without repository bind mounts.
- Confirm PHP-FPM can write under `/var/www/html/storage` and
  `/var/www/html/bootstrap/cache`.
- Confirm Nginx serves compiled files under `/public/build`.
- Confirm the Nginx image and Laravel image contain no secret values.
- Confirm migrations complete successfully.
- Confirm MySQL and FastAPI remain inaccessible from public host ports.

## 8. Verify local development

Use the normal development Compose command:

```text
docker compose up -d --build
```

Confirm:

- `.env.docker` contains only local placeholders or locally created secrets.
- Vite is available on port 5173.
- Laravel is available on port 8080.
- `APP_DEBUG=true` and HTTP cookies remain usable locally.
- Nginx development binding and Laravel source bind mounts only apply with
  `docker-compose.override.yml`.

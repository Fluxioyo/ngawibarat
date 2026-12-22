# Phase 2 Manual Deployment Actions

## Coolify and access

- Enable MFA for Coolify.
- Restrict Coolify dashboard access to VPN or approved administrator IP ranges.
- Use deployment-specific SSH keys and rotate them.
- Review application, webhook, registry, and backup credentials.
- Enable audit logs and failed-login alerting.

## Required production environment variables

- `APP_KEY`
- `APP_URL=https://<canonical-domain>`
- `APP_ENV=production`
- `APP_DEBUG=false`
- `MYSQL_DATABASE`
- `MYSQL_USER`
- `MYSQL_PASSWORD`
- `MYSQL_ROOT_PASSWORD`
- `SUS_ADMIN_PASSWORD_HASH`
- `AI_SERVICE_TOKEN`
- `SESSION_SECURE_COOKIE=true`
- `SESSION_HTTP_ONLY=true`
- `SESSION_SAME_SITE=lax`
- `TRUSTED_PROXIES=<exact Traefik/Coolify proxy IP or CIDR>`

Do not set `TRUSTED_PROXIES=*` or broad private networks unless deliberately
accepted after threat assessment.

## Traefik and HTTPS

- Route only Nginx through the Coolify/Traefik network.
- Do not publish Nginx port 8080 when using a Traefik route.
- Do not publish MySQL or FastAPI ports.
- Enable HTTP-to-HTTPS redirect.
- Enable HSTS after HTTPS validation.
- Configure TLS 1.2/1.3 only.
- Set `APP_URL` to the canonical HTTPS domain.
- Set trusted proxies to exact proxy addresses.
- Verify `Set-Cookie` includes Secure, HttpOnly, and SameSite.
- Verify secure frame and permissions policies.

## SSH and firewall

- Disable password SSH authentication.
- Disable direct root SSH login.
- Allow SSH only from approved administrator sources.
- Default-deny inbound traffic.
- Allow public TCP 80/443 only.
- Restrict Coolify management ports.
- Do not expose MySQL 3306 or FastAPI 8000.

## MySQL

- Use the application user for Laravel only.
- Separate migration/admin credentials from runtime application credentials.
- Revoke schema-wide privileges not required at runtime.
- Verify application user cannot create users or access unrelated databases.
- Enable MySQL TLS where certificate management is feasible.
- Verify no root account is reachable from application containers.

## Secrets

- Provision all secrets in Coolify or a secret manager.
- Rotate the Laravel APP_KEY only through a documented session/data migration plan.
- Generate and rotate a unique SUS password hash.
- Generate a unique AI service token.
- Use separate database application/root passwords.
- Do not put populated values in Compose or Git.

## Backup and restore

- Schedule encrypted MySQL logical or volume backups.
- Store backups off-host and encrypted at rest.
- Define retention and deletion policies.
- Test a restore in an isolated environment.
- Back up Laravel storage and bootstrap/cache state if it contains authoritative data.
- Alert on backup failures and certificate expiry.

## Monitoring

- Centralize application, proxy, container, MySQL, and FastAPI logs.
- Alert on 401/429 bursts, login failures, HTTP 5xx, container unhealthy states,
  database connection failures, disk/memory/CPU pressure, and backup failures.
- Set log rotation and retention.
- Redact passwords, cookies, tokens, and personal data.

## Image remediation

- Track remaining Debian/Alpine fixed packages and rebuild on patched base images.
- Prefer digest-pinned application and OS base images.
- Re-run Trivy and require unresolved critical/high findings to be accepted or
  remediated in writing.
- Keep Composer and npm lockfiles and pin Python requirements.

# Production Deployment Checklist

Use this checklist for a production deploy to Niagahoster KVM 2. Do not deploy if a blocking item is unchecked.

## Blocking deployment gates

- [ ] Critical and high findings from the pre-deployment audit are remediated.
- [ ] Secrets rotated and stored in Coolify secrets or Docker secrets.
- [ ] Vite development server removed from production.
- [ ] Only Nginx is routed through Traefik.
- [ ] MySQL and FastAPI ports are not published to the host.
- [ ] HTTPS is active and HTTP redirects to HTTPS.
- [ ] Backup and restore has been tested.
- [ ] Dependency and image scans are complete with no unresolved critical/high findings.

## Debian 13 hardening

- [ ] Install Debian 13 security updates.
- [ ] Enable automatic security updates or document an approved patch process.
- [ ] Disable or restrict unnecessary services.
- [ ] Install and configure `unattended-upgrades`.
- [ ] Configure time synchronization.
- [ ] Configure persistent journaling and disk/full-disk alerts.
- [ ] Verify filesystem layout and encryption for `/var/lib/docker` and backups.
- [ ] Enable audit logging for privileged actions where required.

## SSH security

- [ ] Use SSH key authentication.
- [ ] Disable password authentication.
- [ ] Disable root SSH login.
- [ ] Use a dedicated administrator account with `sudo`.
- [ ] Change the SSH port only as a supplement, not a replacement for key authentication.
- [ ] Restrict SSH source IP ranges when possible.
- [ ] Configure `MaxAuthTries`, `LoginGraceTime`, and session idle limits.
- [ ] Protect private keys and maintain break-glass access.
- [ ] Verify SSH through the VPS console before disconnecting.

## Firewall

- [ ] Default-deny inbound policy.
- [ ] Allow TCP 22 only from approved administrator sources.
- [ ] Allow TCP 80 and 443 only through the public edge.
- [ ] Restrict Coolify and SSH management ports to approved networks.
- [ ] Do not publish MySQL 3306.
- [ ] Do not publish FastAPI 8000 or Vite 5173.
- [ ] Allow outbound DNS, HTTP/HTTPS, package, and registry traffic only as required.
- [ ] Verify rules with `nft` or `iptables` persistence tooling.

## Coolify security

- [ ] Protect the Coolify dashboard with MFA.
- [ ] Restrict Coolify dashboard access by VPN/firewall/admin IP.
- [ ] Use a dedicated deployment user and rotated webhook tokens.
- [ ] Store secrets in Coolify, not Git or Compose source.
- [ ] Configure SSH key separation for deployment and administration.
- [ ] Enable audit/log retention.
- [ ] Verify application rollback and redeploy procedures.
- [ ] Remove unused applications, domains, proxies, and deployments.

## Docker security

- [ ] Use Docker Engine packages compatible with Debian 13.
- [ ] Do not expose `/var/run/docker.sock` to application containers.
- [ ] Run PHP-FPM, FastAPI, Nginx, and Node as non-root users.
- [ ] Add `no-new-privileges`.
- [ ] Drop unnecessary Linux capabilities.
- [ ] Use read-only root filesystems where feasible.
- [ ] Pin images by digest and replace mutable `latest`.
- [ ] Enable and test health checks.
- [ ] Set restart policies and CPU/memory limits.
- [ ] Scan images for OS/package vulnerabilities.
- [ ] Sign images or verify registry provenance.
- [ ] Restrict Docker socket and registry credentials to deployment tooling.
- [ ] Remove build context secrets and unrelated files with `.dockerignore`.

## Docker Compose and network segmentation

- [ ] Remove the frontend Vite service from production or keep it internal/profiled.
- [ ] Remove host-published `8080` and `5173` ports.
- [ ] Use separate secrets for Laravel and MySQL.
- [ ] Keep MySQL and FastAPI on private Compose networks.
- [ ] Attach only Nginx to the Traefik-facing network.
- [ ] Prevent database and FastAPI access from unapproved containers.
- [ ] Replace writable application bind mounts with image-copy deployment.
- [ ] Mount only necessary runtime data and keep static data read-only.
- [ ] Verify inter-container DNS and no direct host port exposure.

## Traefik and HTTPS

- [ ] Configure the canonical production domain.
- [ ] Enable ACME certificate issuance and secure key storage.
- [ ] Force HTTP to HTTPS.
- [ ] Enable TLS 1.2/1.3 only.
- [ ] Configure HSTS with an initial short max-age and advance only after validation.
- [ ] Configure CSP, frame protection, nosniff, Referrer-Policy, and Permissions-Policy.
- [ ] Trust only Coolify/Traefik as proxy for forwarded headers.
- [ ] Set canonical host and scheme in Laravel.
- [ ] Enable Traefik access and security logs.
- [ ] Configure rate limiting and request-size limits.

## Laravel production settings

- [ ] `APP_ENV=production`.
- [ ] `APP_DEBUG=false`.
- [ ] `APP_URL=https://<domain>`.
- [ ] `APP_KEY` is unique and stored in Coolify secrets.
- [ ] `SESSION_DRIVER=database` or an isolated Redis/other durable session store.
- [ ] `SESSION_SECURE_COOKIE=true`.
- [ ] `SESSION_HTTP_ONLY=true`.
- [ ] `SESSION_SAME_SITE=lax` or stricter.
- [ ] `SESSION_LIFETIME` and `SESSION_EXPIRE_ON_CLOSE` are approved.
- [ ] Cache, queue, and log stores are suitable for production.
- [ ] Run migrations and seed only from a controlled deployment procedure.
- [ ] Review log level and redact sensitive request fields.
- [ ] Replace custom shared SUS authentication with a stronger auth mechanism.
- [ ] Add session regeneration after login.
- [ ] Add throttling to login, survey submission, and prediction routes.
- [ ] Verify CSRF protection on every POST.
- [ ] Verify Blade output escaping and no unsafe HTML rendering.
- [ ] Run `php artisan optimize`, migrations, and configuration checks in CI.
- [ ] Ensure writable directories exist with least privilege.
- [ ] Disable artisan/debug routes or endpoints not used in production.

## FastAPI security

- [ ] Remove wildcard CORS or allow only exact origins.
- [ ] Require service-to-service authentication or mutual TLS.
- [ ] Keep FastAPI out of public host/Traefik routing.
- [ ] Add per-IP and per-service rate limits.
- [ ] Limit request body size and validate Pydantic fields.
- [ ] Add strict route allowlists and HTTP method restrictions.
- [ ] Restrict `/analytics` or remove it if not required.
- [ ] Run FastAPI as non-root with a read-only root filesystem.
- [ ] Verify model digest/signature before startup.
- [ ] Configure exception handling so no internals or stack traces are returned.
- [ ] Pin dependencies and monitor FastAPI/Uvicorn/Pandas/NumPy/scikit-learn advisories.
- [ ] Add health checks that do not disclose dependency or model details.

## MySQL restrictions

- [ ] Create a dedicated application user with least privileges.
- [ ] Use a separate root password and never place it in the Laravel container.
- [ ] Do not publish port 3306.
- [ ] Restrict MySQL container network access.
- [ ] Enable TLS where supported and verify certificate identity.
- [ ] Use strong random passwords of sufficient length.
- [ ] Rotate database credentials after the audit.
- [ ] Configure user grants and schema-level permissions.
- [ ] Enable slow-query, connection, and authentication logs.
- [ ] Remove temporary or test databases/users.
- [ ] Verify no default accounts remain.

## Backup and recovery

- [ ] Automated MySQL dumps run off-host.
- [ ] Laravel storage and configuration backups are separated.
- [ ] Backups are encrypted in transit and at rest.
- [ ] Backup keys are separate from application secrets.
- [ ] Retention and deletion policies are documented.
- [ ] Restore procedure is tested quarterly or after schema changes.
- [ ] Recovery Point and Recovery Time Objectives are recorded.
- [ ] Backup job failures alert an administrator.

## Monitoring and logging

- [ ] Centralize application, proxy, container, and host logs.
- [ ] Redact passwords, cookies, tokens, and personal data.
- [ ] Alert on repeated login failures and HTTP `5xx`.
- [ ] Alert on disk, memory, CPU, database connection, and container-health issues.
- [ ] Alert on certificate expiry and renewal failure.
- [ ] Configure log rotation and retention.
- [ ] Create incident response and evidence-preservation procedures.
- [ ] Test alerts before go-live.

## Dependency and image verification

- [ ] `composer.lock` installed with `--no-dev` where appropriate.
- [ ] Composer audit completed.
- [ ] `npm ci` and npm audit completed.
- [ ] Python requirements pinned and pip-audit or Safety scan completed.
- [ ] Built images scanned with Trivy or equivalent.
- [ ] No unresolved critical/high vulnerabilities.
- [ ] SBOM generated and retained.
- [ ] Rebuild schedules are defined.

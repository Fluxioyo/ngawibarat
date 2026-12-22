# Final Project Handover

**Project:** TransJakarta Demand Intelligence
**Status:** Academic prototype handover
**Handover date:** 2026-12-22

## Project Overview

This project is a controlled academic demonstration for analyzing and estimating
historical recorded TransJakarta tap-in transactions. It is not connected to live
TransJakarta operational systems and must not be presented as a real-time passenger,
crowding, occupancy, or bus-operation system.

Predictions use the date, corridor, direction, hour, and historical lag/rolling
features. The target represents recorded tap-in transactions per hour.

## Architecture Summary

- Laravel application with PHP-FPM and Blade views
- FastAPI model inference service
- MySQL 8.4 for application and prediction records
- Nginx reverse proxy
- Docker Compose development/production separation
- Vite development workflow for local frontend work
- Internal Docker networks and no published production MySQL/FastAPI ports

## Implemented Features

- Dashboard, historical route analytics, route directory, journey-planner
  demonstration, smart nearby-transit view, SUS survey, and SUS administration
- Laravel-to-FastAPI prediction requests and MySQL prediction persistence
- Compiled Nginx-served frontend assets for production-style images
- Separate local and production Compose configurations
- Defensive security headers and route throttles
- SUS password-hash authentication with throttling and session invalidation
- Internal FastAPI service-token authentication

## AI Model and Evaluation

- Selected model: Linear Regression
- Holdout MAE: 0.7144
- Holdout RMSE: 0.8843
- Holdout R2: 0.1466

The R2 value is modest. Predictions should be treated as estimates for the
April 2023 historical data context and should not be presented as highly accurate
or as real bus occupancy. They do not represent actual passenger counts or live
vehicle occupancy.

## Security Improvements

### Phase 1

- Secrets moved outside repository configuration for deployment use
- SUS shared plaintext password replaced by Laravel password hashing
- Login throttling and session regeneration/invalidation added
- Vite development service separated from production Compose
- Writable Laravel source bind mounts removed from production configuration
- Secure session-cookie defaults and trusted-proxy validation added

### Phase 2

- Laravel PHP-FPM runs as UID 33
- FastAPI runs as UID 10001
- FastAPI routes require an internal service token
- Wildcard CORS was removed
- Laravel and FastAPI route abuse controls were added
- Compose uses separate edge/backend/data networks
- Containers use restart/resource policies and Laravel/FastAPI privilege controls
- Defensive application and Nginx headers were added
- league/commonmark was updated to 2.11.1
- PHP and Nginx base images were moved to more current compatible tags

## Local Runtime Validation

Documented local Docker validation confirmed:

- Laravel, FastAPI, MySQL, Nginx, and frontend containers started
- Container health checks passed
- Laravel health and writable runtime directories passed
- FastAPI missing-token requests returned 401
- FastAPI valid-token requests returned 200
- Laravel prediction POST completed successfully
- A prediction was persisted in MySQL
- Compiled frontend assets were served through Nginx
- No public host port mapping was observed for MySQL or FastAPI

These checks used isolated dummy test secrets and do not establish production
security or operational readiness.

## Validation Results

- Laravel: 26 PHPUnit tests, 105 assertions, passed
- FastAPI: 6 unittest cases, passed
- Composer audit: no known vulnerability advisories after the lock update
- npm production audit: 0 vulnerabilities
- pip-audit for FastAPI requirements: no known vulnerabilities
- Docker image builds and isolated container runtime checks passed

## Known Limitations

- Historical data is limited to April 2023.
- Predictions estimate recorded tap-in transaction demand, not occupancy.
- Missing hourly observations are not assumed to be actual zero demand.
- R2 0.1466 indicates modest holdout predictive performance.
- Stop coordinates remain source-reported/unverified where applicable.
- FastAPI in-memory rate limiting is process-local.
- CSP is not fully enforced to preserve the existing Leaflet/Chart.js integration.
- Trivy image scans reported unresolved Critical/High OS package findings.
- Coolify, Traefik, real TLS, firewall, MySQL TLS/grants, backups, and restore
  testing remain to be validated on a real VPS.

## Outstanding Production-Only Tasks

- Provision real secrets in Coolify or a secret manager.
- Configure exact trusted Traefik/Coolify proxy addresses.
- Enable HTTPS and HTTP-to-HTTPS redirect.
- Configure firewall and SSH hardening.
- Enable Coolify MFA and dashboard restrictions.
- Verify MySQL least-privilege grants and optional TLS.
- Implement encrypted off-host backups and restore testing.
- Verify remaining base-image Critical/High findings and rebuild as fixes become
  available.
- Configure centralized logging and monitoring.

## Final Readiness Verdict

- **Academic demonstration readiness:** READY
- **Local Docker runtime readiness:** READY
- **Production deployment readiness:** NOT READY

The prototype is suitable for a controlled academic demonstration and has passed
the documented local Docker validation. It is not ready for public deployment or
operational use until the outstanding infrastructure, secret, backup, proxy, HTTPS,
and unresolved image-vulnerability work is completed.

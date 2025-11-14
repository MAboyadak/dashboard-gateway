# Deployment Guide

This document describes how to deploy the **Dashboard Service** in a production-like environment.

> This project is intentionally generic and safe for public use. All hostnames and secrets in the examples below are placeholders and should be customized for your environment.

## 1. Containerized Deployment

The recommended way to deploy this service is as a **containerized microservice**.

### Build the Image

```bash
docker build -t dashboard-service:latest .
``+

### Run the Container (Basic Example)

```bash
docker run -d \
  --name dashboard-service \
  --env-file .env \
  -p 8000:8000 \
  dashboard-service:latest
```

In a real environment, you would typically:

- Use an orchestrator like **Kubernetes**, **ECS**, or **Docker Swarm**.
- Place this service behind an API gateway or load balancer (e.g. NGINX, AWS ALB).

## 2. Required Environment Variables

At minimum, configure the following for production:

- **Application**
  - `APP_ENV=production`
  - `APP_DEBUG=false`
  - `APP_URL=https://your-dashboard-api.example.com`
  - `APP_KEY` and `JWT_KEY` set to strong, secret values.

- **Redis**
  - `REDIS_HOST` pointing to your Redis instance/cluster.
  - `REDIS_PASSWORD` if authentication is enabled.

- **External Services**
  - `BASE_SERVICE_URL`, `ORDERING_SERVICE_URL`, `BUSINESS_ANALYTICS_SERVICE_URL`,
    `AUDIT_SERVICE_URL`, `NOTIFICATION_SERVICE_URL`, `DASHBOARD_URL`, `RESET_PASSWORD_URL`
    all pointing to your real internal services and frontend.

- **Logging / Graylog**
  - `GRAYLOG_ENVIRONMENT` (e.g. `production`)
  - `GRAYLOG_HOST`, `GRAYLOG_PORT`, and optionally `GRAYLOG_APIS_TRANSPORT`

## 3. Database & Storage

By default, the service uses SQLite for convenience. For production:

- Switch to a managed database (MySQL/PostgreSQL) by setting:
  - `DB_CONNECTION=mysql` (or `pgsql`)
  - `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- Ensure persistent storage for:
  - Database (if self-hosted).
  - Logs (if not centralized).

Run migrations as part of your deployment:

```bash
php artisan migrate --force
```

## 4. Health Checks

Expose a simple health endpoint (e.g. `GET /api/health`) or reuse an existing lightweight endpoint (such as a simple authenticated/no-op route) for:

- Load balancer health checks.
- Kubernetes liveness/readiness probes.

Example Kubernetes probe (conceptual):

```yaml
livenessProbe:
  httpGet:
    path: /api/health
    port: 8000
  initialDelaySeconds: 30
  periodSeconds: 10
```

## 5. Monitoring & Observability

- Ship logs to **Graylog** using the configured GELF channels (`gelf`, `apis-gelf`, `trusted-gelf`).
- Aggregate metrics using your preferred APM (Datadog, New Relic, Prometheus, etc.).
- Track:
  - HTTP error rates and latency.
  - External service availability (auth, ordering, analytics, audit).
  - Redis cache hit/miss ratio.

## 6. Security Considerations

- Ensure all external communication is over **HTTPS** in production.
- Keep JWT keys and APP keys in a **secure secret manager** (AWS Secrets Manager, Vault, etc.) rather than plain `.env` files.
- Restrict network access so that:
  - Only the dashboard frontend and internal services can reach this API.
  - Only this API can talk to internal microservices and Redis.



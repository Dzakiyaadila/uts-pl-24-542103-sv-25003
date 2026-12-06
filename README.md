# EndpointWatch

EndpointWatch is a lightweight HTTP endpoint monitoring application that tracks endpoint availability, response time, validation failures, and incident recovery.

The application provides a centralized dashboard for monitoring endpoints through manual and scheduled checks, supported by structured logging, dependency healthchecks, and infrastructure observability.

**Current version:** v0.1.0 — MVP

## 1. Features

### Endpoint Monitoring

- Create, update, delete, and manage monitoring endpoints.
- Configure expected HTTP status, request timeout, latency threshold, and JSON validation.
- Execute manual endpoint checks.
- Schedule automatic checks every minute.
- View monitoring history and response time analytics.
- Pause and resume automatic monitoring.

### Automatic Incident Tracking

- Automatically open an incident after three consecutive failed checks.
- Prevent duplicate open incidents for the same endpoint.
- Automatically resolve incidents after a successful check.
- Record incident opening and recovery timestamps.
- Display incident history and status through a dedicated dashboard.

### Authentication and Security

- Token-based authentication using Laravel Sanctum.
- Owner-scoped access to endpoints, monitoring history, and incidents.
- URL allowlist for monitoring targets.
- Environment-based secret configuration.
- Internal monitoring services with localhost-bound web interfaces.

### Observability

- Structured JSON logging with INFO, WARNING, and ERROR levels.
- PostgreSQL and Redis dependency healthchecks.
- Docker healthchecks and log rotation.
- Prometheus application and infrastructure metrics.
- Custom Grafana monitoring dashboard.
- Prometheus alert rules for target availability and container memory usage.

## 2. Technology Stack

| Layer | Technology |
|---|---|
| Frontend | Vue 3, Vite, Axios, Vue Router |
| Backend | Laravel 12, PHP 8.2 |
| Authentication | Laravel Sanctum |
| Database | PostgreSQL 16 |
| Cache and Queue | Redis 7 |
| Web Server | Apache, Nginx |
| Background Processing | Laravel Scheduler and Queue Worker |
| Monitoring | Prometheus, Grafana |
| Infrastructure Metrics | cAdvisor, Node Exporter |
| Containerization | Docker, Docker Compose |
| Testing | PHPUnit, Laravel Feature Tests |
| CI/CD | GitHub Actions, GitHub Container Registry |

## 3. System Architecture

```mermaid
flowchart TD
    User[User] --> FE[Vue Frontend / Nginx]
    FE --> BE[Laravel Backend / Apache]
    BE --> DB[(PostgreSQL)]
    BE --> Redis[(Redis)]

    Scheduler[Laravel Scheduler] --> Redis
    Redis --> Worker[Queue Worker]

    BE --> Engine[Endpoint Monitoring Engine]
    Worker --> Engine

    Engine --> Target[Monitored HTTP Endpoint]
    Engine --> Incident[Incident Service]
    Engine --> DB
    Incident --> DB

    Prometheus[Prometheus] -->|Scrape application metrics| BE
    Prometheus -->|Scrape container metrics| cAdvisor
    Prometheus -->|Scrape system metrics| NodeExporter[Node Exporter]

    Grafana -->|Query metrics| Prometheus
    Prometheus --> Alerts[Alert Rules]
```

The application uses a containerized architecture with separate services for frontend, backend, database, background processing, and monitoring.

Manual and scheduled endpoint checks use the same monitoring engine and incident lifecycle logic.

## 4. Project Structure

```text
.
├── backend/
│   ├── app/
│   │   ├── Console/
│   │   ├── Http/
│   │   ├── Jobs/
│   │   ├── Models/
│   │   └── Services/
│   ├── database/
│   ├── routes/
│   └── tests/
├── frontend/
│   └── src/
│       ├── components/
│       ├── layouts/
│       ├── router/
│       ├── services/
│       └── views/
├── monitoring/
│   ├── prometheus/
│   │   ├── prometheus.yml
│   │   └── alerts.yml
│   └── grafana/
│       ├── dashboards/
│       └── provisioning/
├── docs/
├── docker-compose.yml
├── .env.example
├── PRD.md
├── erd.md
├── openapi.yaml
├── plan.md
└── README.md
```

## 5. Getting Started

### Prerequisites

- Git
- Docker Engine or Docker Desktop
- Docker Compose
- PHP and Composer for local backend development and testing
- Node.js and npm for local frontend development

### Clone the Repository

```bash
git clone https://github.com/Dzakiyaadila/uts-pl-24-542103-sv-25003.git

cd uts-pl-24-542103-sv-25003
```

### Environment Configuration

Copy the example environment file if `.env` does not already exist.

```bash
cp .env.example .env
```

Configure the required environment variables in the root `.env` file.

| Variable | Example / Purpose |
|---|---|
| COMPOSE_PROJECT_NAME | orderly |
| APP_NAME | EndpointWatch |
| APP_ENV | local |
| APP_DEBUG | true for local development only |
| APP_KEY | Valid Laravel application key |
| APP_URL | http://localhost:8081 |
| DB_CONNECTION | pgsql |
| DB_HOST | db |
| DB_PORT | 5432 |
| DB_DATABASE | orderly_dev |
| DB_USERNAME | orderly_app |
| DB_PASSWORD | Set a secure password |
| FRONTEND_PORT | 8081 |
| VITE_API_URL | /api |
| CACHE_STORE | redis |
| QUEUE_CONNECTION | redis |
| SESSION_DRIVER | redis |
| REDIS_CLIENT | predis |
| REDIS_HOST | redis |
| REDIS_PORT | 6379 |
| REDIS_PASSWORD | null |
| REDIS_DB | 0 |
| REDIS_CACHE_DB | 1 |
| REDIS_QUEUE_RETRY_AFTER | 90 |
| METRICS_REDIS_DB | 2 |
| LOG_CHANNEL | stdout |
| LOG_LEVEL | info |
| PROMETHEUS_PORT | 9090 |
| GRAFANA_PORT | 3000 |
| GRAFANA_ADMIN_USER | admin |
| GRAFANA_PASS | Set a secure password |

Generate a Laravel application key from the local backend installation:

```bash
cd backend
php artisan key:generate --show
cd ..
```

Copy the generated key into `APP_KEY` in the root `.env` file.

Never commit actual credentials or `.env` files to the repository.

### Start the Application

```bash
docker compose config --quiet

docker compose up -d --build

docker compose ps
```

Database migrations are executed automatically during backend startup.

### Create a Development User

```bash
docker compose exec backend php artisan orderly:create-dev-user
```

Follow the interactive prompts to create a development account.

### Access the Services

| Service | URL |
|---|---|
| EndpointWatch | http://localhost:8081 |
| Application Healthcheck | http://localhost:8081/health |
| Prometheus | http://localhost:9090 |
| Grafana | http://localhost:3000 |

The application port depends on the configured `FRONTEND_PORT`.

### Stop the Application

```bash
docker compose down
```

Persistent volumes retain PostgreSQL, Redis, Prometheus, and Grafana data.

Avoid using `docker compose down -v` unless permanent volume deletion is intended.

## 6. Docker Services

| Service | Responsibility |
|---|---|
| frontend | Vue application and Nginx reverse proxy |
| backend | Laravel REST API |
| db | PostgreSQL database |
| redis | Cache, queue, and metrics storage |
| worker | Background endpoint checks |
| scheduler | Periodic monitoring job dispatch |
| prometheus | Metrics collection and alert evaluation |
| grafana | Monitoring dashboard |
| cadvisor | Container resource metrics |
| node-exporter | System resource metrics |

Backend, PostgreSQL, and Redis use Docker healthchecks to verify service availability.

## 7. API Overview

Protected endpoints require a valid Laravel Sanctum bearer token.

### Authentication

| Method | Endpoint | Description |
|---|---|---|
| POST | /api/login | Authenticate user |
| POST | /api/logout | Revoke authentication token |
| GET | /api/user | Retrieve authenticated user |

### Endpoint Monitoring

| Method | Endpoint | Description |
|---|---|---|
| GET | /api/endpoints | List owned endpoints |
| POST | /api/endpoints | Create endpoint |
| GET | /api/endpoints/{id} | Retrieve endpoint details |
| PATCH | /api/endpoints/{id} | Update endpoint configuration |
| DELETE | /api/endpoints/{id} | Delete endpoint |
| POST | /api/endpoints/{id}/check | Execute manual check |
| GET | /api/endpoints/{id}/checks | Retrieve check history |

### Incident Tracking

| Method | Endpoint | Description |
|---|---|---|
| GET | /api/incidents | Retrieve owned incident history |

Example incident response:

```json
{
  "data": [
    {
      "id": 1,
      "endpoint_id": 5,
      "endpoint_name": "Example Website",
      "status": "open",
      "opened_at": "2026-12-06T12:00:00Z",
      "resolved_at": null
    }
  ]
}
```

See [openapi.yaml](openapi.yaml) for the incident API contract.

### Health and Metrics

| Method | Endpoint | Description |
|---|---|---|
| GET | /health | PostgreSQL and Redis dependency health |
| GET | /metrics | Internal Prometheus application metrics |

The metrics endpoint is intended for internal Prometheus scraping.

## 8. Automatic Incident Tracking

Incidents represent sustained monitoring failures rather than individual failed checks.

### Business Rules

| Check sequence | System behavior |
|---|---|
| First failure | Increment failure counter |
| Second consecutive failure | Increment failure counter |
| Third consecutive failure | Open an incident |
| Further failures | Keep the existing incident open |
| Successful check | Reset counter and resolve open incident |

Each endpoint can have only one open incident at a time.

Incident status is derived from `resolved_at` rather than stored as a separate status column.

Database transactions, row-level locking, and a PostgreSQL partial unique index protect data consistency and prevent duplicate open incidents.

Both manual and scheduled checks follow the same incident lifecycle.

### Verify the Incident Lifecycle

1. Create an endpoint targeting https://example.com.
2. Set the expected HTTP status to 201.
3. Disable automatic monitoring for controlled manual testing.
4. Run three consecutive failed checks.
5. Open the Incidents page and verify that an incident is created.
6. Run another failed check and verify that no duplicate incident is created.
7. Change the expected HTTP status to 200.
8. Run a successful check and verify that the incident becomes resolved.

This scenario simulates a monitoring validation failure rather than an actual external server outage.

## 9. Logging and Healthchecks

### Structured Logging

Laravel application logs are written to stdout in JSON format.

Logs include structured information such as:

- Actor
- Action
- Cause
- Endpoint identifier
- Check identifier
- HTTP status
- Response time

Inspect application logs:

```bash
docker compose logs --tail=50 backend worker
```

### Dependency Healthcheck

The `/health` endpoint checks PostgreSQL connectivity and Redis cache operations.

```bash
curl -i http://localhost:8081/health
```

The application returns HTTP 200 when both dependencies are healthy and HTTP 503 when one or more dependencies fail.

### Log Rotation

All Docker services use the json-file logging driver with the following limits:

| Parameter | Value |
|---|---|
| Maximum file size | 10 MB |
| Maximum files | 3 |

## 10. Monitoring and Observability

### Prometheus

Prometheus collects application and infrastructure metrics every 15 seconds.

| Scrape job | Target |
|---|---|
| prometheus | localhost:9090 |
| laravel | backend:80/metrics |
| container | cadvisor:8080 |
| server | node-exporter:9100 |

Application metrics include:

- `endpointwatch_http_requests_total`
- `endpointwatch_http_request_duration_seconds`

Prometheus configuration is available in `monitoring/prometheus/`.

### Grafana

Grafana uses Prometheus as its datasource. The custom dashboard is automatically loaded through provisioning.

The dashboard includes six monitoring panels:

1. Monitoring target reachability.
2. HTTP requests per second.
3. CPU usage per container.
4. Memory usage per container.
5. HTTP 5xx error rate.
6. P95 HTTP request duration.

Dashboard configuration is stored in `monitoring/grafana/dashboards/endpointwatch.json`.

### Alert Rules

| Alert | Condition | Duration | Severity |
|---|---|---|---|
| MonitoringTargetDown | Monitoring target is unreachable | 1 minute | Critical |
| ContainerHighMemoryUsage | Container service memory exceeds 512 MiB | 2 minutes | Warning |

Prometheus alert rules provide descriptive annotations and recommended investigation actions.

## 11. Testing

Backend tests use PHPUnit and a dedicated PostgreSQL testing database.

Configure `backend/.env.testing` to connect to an isolated testing database before running tests.

Never execute tests using RefreshDatabase against the development database.

### Backend Tests

From the backend directory:

```bash
composer validate --strict

php artisan test --filter=Incident

php artisan test
```

Recorded local regression testing results:

| Test category | Passed |
|---|---:|
| Existing regression tests | 41 |
| Incident acceptance tests | 9 |
| Total | 50 |

Total assertions: 274.

The incident acceptance tests were committed before business logic implementation using the RED–GREEN development approach.

### Frontend Build

From the frontend directory:

```bash
npm ci
npm run build
```

### Integration Verification

Integration testing covers:

- Database constraints.
- Manual incident creation and recovery.
- Duplicate incident prevention.
- Scheduler and worker integration.
- Frontend and backend integration.
- Dependency healthchecks.
- Prometheus target availability.
- Grafana dashboard functionality.

## 12. CI/CD

GitHub Actions performs automated validation, backend testing, frontend builds, and container image builds.

The existing container publishing workflow uses GitHub Container Registry.

Published container images do not represent a hosted application or production deployment.

Development changes are maintained in feature branches and integrated through pull requests.

## 13. Current Limitations

EndpointWatch is currently a development-stage MVP.

- Monitoring targets are restricted by a URL allowlist.
- Monitoring intervals are fixed at one minute for active endpoints.
- The incident threshold is fixed at three consecutive failed checks.
- External incident notifications are not implemented.
- Incident history does not include pagination or filtering.
- Historical checks before incident tracking activation are not reconstructed into incidents.
- Concurrent check results are processed in database persistence order.
- Monitoring infrastructure is designed for a local Docker Compose environment.
- cAdvisor requires elevated container privileges and access to Docker and containerd sockets.
- Production security, dependency auditing, scalability, and deployment architecture require further evaluation.

## 14. Documentation

| Document | Description |
|---|---|
| [PRD.md](PRD.md) | Incident tracking feature requirements |
| [erd.md](erd.md) | Incident tracking database design |
| [openapi.yaml](openapi.yaml) | Incident API contract |
| [plan.md](plan.md) | Feature implementation plan |
| [Docker Compose](docker-compose.yml) | Application and monitoring infrastructure |
| [Prometheus Configuration](monitoring/prometheus/prometheus.yml) | Metrics collection |
| [Alert Rules](monitoring/prometheus/alerts.yml) | Alert configuration |
| [Grafana Dashboard](monitoring/grafana/dashboards/endpointwatch.json) | Dashboard definition |

## 15. Project Evolution

EndpointWatch originated from Orderly, a containerized order management application developed for an academic software engineering project.

The original repository history and infrastructure foundations are preserved.

The application has evolved through the following stages:

| Stage | Implementation |
|---|---|
| Initial Project | Orderly application and containerized infrastructure |
| EndpointWatch MVP | HTTP endpoint monitoring and scheduled checks |
| KEPL Assignment 6 | Structured logging and dependency healthchecks |
| KEPL Assignment 7 | Prometheus and Grafana monitoring |
| KEPL Assignment 8 | Automatic incident tracking and RED–GREEN development |

The current implementation establishes a technical foundation for further research, product discovery, and system design.

## Author

Dzakiya Hakima Adila

Software Engineering Technology — Universitas Gadjah Mada, Indonesia.
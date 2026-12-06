# EndpointWatch

**Version:** v0.1.0 (MVP)

## Overview

EndpointWatch is an API health and performance monitoring application developed as an evolution of the existing UTS software project.

The application allows authenticated users to configure HTTP monitoring targets, execute manual checks, schedule automatic checks, and analyze monitoring results.

## Features

- User authentication using Laravel Sanctum
- Endpoint creation, update, and deletion
- HTTP GET monitoring
- Expected HTTP status validation
- Request timeout configuration
- Response time threshold validation
- Optional JSON response validation
- Manual monitoring checks
- Automatic monitoring scheduled every minute
- Pause and resume automatic monitoring
- Monitoring overview dashboard
- Endpoint health distribution
- Response time analytics
- Check success rate visualization
- Paginated monitoring history
- Failure reason reporting
- Endpoint ownership authorization

## Technology Stack

| Component       | Technology      |
|-----------------|-----------------|
| Frontend        | Vue 3, Vite     |
| Routing         | Vue Router      |
| HTTP Client     | Axios           |
| Icons           | Lucide          |
| Backend         | Laravel 12      |
| Authentication  | Laravel Sanctum |
| Database        | PostgreSQL 16   |
| Cache and Queue | Redis 7         |
| Redis Client    | Predis          |
| Reverse Proxy   | Nginx           |
| Web Server      | Apache          |
| Infrastructure  | Docker Compose  |

## Architecture

EndpointWatch uses a modular monolithic architecture with asynchronous background processing.

The Laravel application is shared by the backend, queue worker, and scheduler containers.

1. The scheduler dispatches monitoring jobs every minute.
2. Redis stores the queued jobs.
3. The worker executes HTTP monitoring checks.
4. Monitoring results are persisted in PostgreSQL.
5. The Vue frontend retrieves monitoring results through the authenticated Laravel REST API.

### Docker Compose Services

- `frontend`
- `backend`
- `db`
- `redis`
- `worker`
- `scheduler`

## Getting Started

### Prerequisites

- Docker
- Docker Compose

### Installation

1. Create the root environment file:

   ```bash
   cp .env.example .env
   ```

2. Configure `APP_KEY`, database credentials, frontend port, and allowed monitoring URLs.

3. Start the application:

   ```bash
   docker compose up -d --build
   ```

4. Verify running services:

   ```bash
   docker compose ps
   ```

5. If a development user does not exist, use the existing development-user command:

   ```bash
   docker compose exec backend php artisan orderly:create-dev-user
   ```

6. Open the application using the configured frontend port. The default example is <http://127.0.0.1:8080>.

## Monitoring Configuration

Each endpoint supports:

- Name
- Target URL
- Expected HTTP status
- Timeout (seconds)
- Latency threshold (milliseconds)
- JSON response validation
- Automatic monitoring state

> **Note:** Monitoring URLs must match the server-side `MONITOR_ALLOWED_URLS` configuration. The application supports HTTP GET requests only.

## API Reference

All endpoint management routes require authentication.

| Method | Route                       | Description            |
|--------|-----------------------------|------------------------|
| POST   | `/api/login`                | Authenticate user      |
| POST   | `/api/logout`               | Sign out               |
| GET    | `/api/endpoints`            | List endpoints         |
| POST   | `/api/endpoints`            | Create endpoint        |
| GET    | `/api/endpoints/{id}`       | Retrieve endpoint      |
| PATCH  | `/api/endpoints/{id}`       | Update endpoint        |
| DELETE | `/api/endpoints/{id}`       | Delete endpoint        |
| POST   | `/api/endpoints/{id}/check` | Execute check          |
| GET    | `/api/endpoints/{id}/checks`| Retrieve check history |

## Monitoring Status

| Status      | Description                                         |
|-------------|-----------------------------------------------------|
| **Healthy** | The latest monitoring check passed.                 |
| **Failed**  | The latest monitoring check failed.                 |
| **Pending** | The endpoint has no recorded monitoring results.    |
| **Paused**  | Automatic monitoring is disabled.                   |

Manual checks are permitted for paused endpoints.

## Analytics

- Endpoint analytics are calculated from a maximum of 50 recent monitoring checks.
- The success rate represents successful checks divided by total sampled checks. It does **not** represent continuously measured availability.
- Latency statistics use available measured response times.

## Testing

### Backend

```bash
cd backend
php artisan test
```

> Backend automated tests require a separate configured PostgreSQL testing database.

### Frontend

```bash
cd frontend
npm ci
npm run lint
npm run build
```

## Security

- Authenticated API access
- Endpoint ownership checks
- Server-side URL allowlist
- HTTP redirects disabled during monitoring
- Server-side input validation
- Database and Redis ports are not publicly exposed by the default Docker Compose configuration
- Raw target response bodies are not persisted

## MVP Limitations

- Fixed one-minute scheduling interval
- HTTP GET monitoring only
- Exact URL allowlist
- No notification delivery
- No incident management
- No public status page
- No team collaboration
- No continuous availability measurement
- Additional network-level security is required before exposing arbitrary external monitoring targets

## Planned Software Evolution

The following capabilities will be developed separately:

- Structured logging and dependency health checks
- Infrastructure monitoring with Prometheus and Grafana
- Incident detection based on monitoring failures

## Legacy Compatibility

The existing UTS repository history and backend domain components are retained during the application evolution.

Internal development commands, database identifiers, and Docker volume names may retain the original **Orderly** naming.
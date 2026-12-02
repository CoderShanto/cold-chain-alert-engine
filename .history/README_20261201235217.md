# Cold-Chain Alert Engine

**A Multi-Tenant Cold-Chain Monitoring & Alerting Backend**

A production-oriented, API-first backend for monitoring temperature sensors, evaluating configurable alert rules, and delivering reliable, signed webhook notifications.

Built with **Laravel 13, PHP, MySQL, Redis, and Laravel Queues**.

---

## Table of Contents

- [Project Overview](#project-overview)
- [Core Features](#core-features)
- [Technology Stack](#technology-stack)
- [System Architecture](#system-architecture)
- [Multi-Tenancy Strategy](#multi-tenancy-strategy)
- [Alert Engine & State Management](#alert-engine--state-management)
- [Webhook Delivery & Reliability](#webhook-delivery--reliability)
- [Installation & Setup](#installation--setup)
- [Docker-Based Development Setup](#docker-based-development-setup)
- [Environment Configuration](#environment-configuration)
- [Database Migration & Seeding](#database-migration--seeding)
- [Running the Application](#running-the-application)
- [Authentication & Authorization](#authentication--authorization)
- [API Reference & Documentation](#api-reference--documentation)
- [Automated Testing](#automated-testing)
- [Sensor Simulator](#sensor-simulator)
- [Mock Webhook Receiver](#mock-webhook-receiver)
- [Project Structure](#project-structure)
- [Security Considerations](#security-considerations)
- [Performance Considerations](#performance-considerations)
- [Design Decisions & Trade-offs](#design-decisions--trade-offs)
- [Known Limitations](#known-limitations)
- [Submission Resources](#submission-resources)
- [Author](#author)

---

## Project Overview

The Cold-Chain Alert Engine is a multi-tenant monitoring platform designed to help organizations monitor temperature-sensitive environments, such as pharmaceutical refrigerators, medical storage facilities, and cold-chain logistics systems.

Each organization (tenant) can register sensors, configure temperature alert rules, and register webhook endpoints to receive notifications when critical conditions occur.

### Example Scenario

A pharmaceutical refrigerator must maintain a temperature below **8°C**.

An organization configures an alert rule:

- Sensor: `fridge-01`
- Condition: Temperature `> 8°C`
- Duration: 10 minutes

If the temperature remains above the configured threshold for the required duration, the system transitions the alert to `ALERTING` and dispatches a signed webhook notification.

When a subsequent reading returns to the normal range, the alert transitions to `RESOLVED`.

### Key Design Goals

- Strict tenant data isolation.
- Fast and asynchronous sensor ingestion.
- Reliable alert-state transitions.
- Duplicate alert prevention.
- Queue-based webhook delivery.
- HMAC-SHA256 webhook signing.
- Retry handling with exponential backoff.
- Secure authentication and role-based authorization.
- Optimized and paginated reporting APIs.
- Containerized development environment.
- Automated testing and integration testing utilities.

---

## Core Features

### 1. Authentication & Authorization

- Laravel Sanctum-based authentication.
- Bearer token authentication for dashboard users.
- Sensor API key authentication for incoming readings.
- Two roles: `Owner` and `Staff`.
- Policy-based authorization using Laravel Policies.
- Owner-only management operations.
- Staff read-only access to monitoring information.

### 2. Multi-Tenancy

- Tenant resolution through the `X-Tenant-ID` request header for authenticated dashboard APIs.
- User-tenant membership verification through `ResolveTenant` middleware.
- Tenant-scoped resource access.
- Cross-tenant resource requests return `404 Not Found`.
- Sensor ingestion resolves the tenant through the sensor API key.
- Sensor API keys are stored as SHA-256 hashes.
- Tenant context is maintained in background processing.

### 3. Sensor Reading Ingestion

Endpoint: `POST /api/readings`

- Authenticated using a sensor API key.
- Validates sensor ownership and incoming reading data.
- Returns `202 Accepted` without waiting for background processing.
- Processes readings through Laravel Queues.
- Prevents duplicate readings using a unique `(sensor_id, timestamp)` constraint.
- Handles out-of-order readings using the reading timestamp.
- Rejects timestamps more than five minutes in the future.

### 4. Alert Engine

- Configurable rules using `>` and `<` conditions.
- Configurable threshold and duration.
- Supports immediate alerts when duration is `0`.
- Alert states: `OK`, `ALERTING`, and `RESOLVED`.
- State-change-based webhook dispatching.
- Prevents repeated trigger events while an alert remains active.
- Maintains alert history, including start time, end time, and triggering value.

### 5. Webhook Engine

- Supports `alert.triggered`, `alert.resolved`, and `sensor.offline`.
- HMAC-SHA256 payload signing.
- Queue-based asynchronous delivery.
- Five-second timeout per delivery attempt.
- Exponential backoff retry strategy.
- Persistent delivery logs.
- Manual webhook resend by an Owner.
- SSRF protection against localhost and private IP destinations.

### 6. Sensor Offline Detection

- Scheduled command: `sensors:check-offline`.
- Checks sensor activity against `offline_after_minutes`.
- Dispatches `sensor.offline` events through the webhook delivery pipeline.
- Designed to send one offline notification per outage rather than repeatedly notifying during the same outage.

### 7. Reporting

- Alert history with filtering.
- Sensor status with latest reading and online/offline information.
- Webhook delivery logs with endpoint and status filters.
- Pagination for list endpoints.
- Query optimization to reduce unnecessary database operations.

### 8. API Rate Limiting

Configured rate limits:

| API Category | Rate Limit |
|---|---:|
| Sensor ingestion | 60 requests/minute per API key |
| Authenticated API | 120 requests/minute per user |
| Login | 5 requests/minute and 20/day per IP |

Rate-limited requests return HTTP `429 Too Many Requests` with a JSON response containing retry information.

### 9. Development and Testing Utilities

- Docker-based development setup.
- Automated test suites.
- Postman API collection.
- Command-line sensor simulator.
- Mock webhook receiver for signature verification.

---

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP 8.3+ | Backend programming language |
| Laravel 13 | Backend framework |
| MySQL 8+ | Relational database |
| Redis | Queue backend |
| Laravel Sanctum | User authentication |
| Laravel Queues | Asynchronous processing |
| Laravel Policies | Role-based authorization |
| Eloquent ORM | Database interaction |
| PHPUnit | Automated testing |
| Postman | API testing and documentation |
| Docker | Containerized development environment |

---

## System Architecture

The application follows a layered architecture that separates API handling, business logic, persistence, and background processing.

### High-Level Architecture

```mermaid
flowchart TD
    A[Temperature Sensor] -->|API Key| B[POST /api/readings]
    B --> C[Validate Request]
    C --> D[Return 202 Accepted]
    C --> E[Laravel Queue]
    E --> F[Process Sensor Reading]
    F --> G[(Readings Database)]
    F --> H[Alert Engine]
    H --> I{Alert State Changed?}
    I -->|Yes| J[Create Alert Event]
    I -->|No| K[No Duplicate Event]
    J --> L[Webhook Queue]
    L --> M[HMAC-SHA256 Signing]
    M --> N[External Webhook Endpoint]
    N --> O[Delivery Log]
    N -->|Failure| P[Exponential Backoff Retry]
    P --> L
```

### Request Processing Flow

1. A sensor sends a reading to the ingestion API.
2. The application authenticates the sensor API key.
3. The request is validated.
4. The API returns `202 Accepted`.
5. A background job processes the reading.
6. The reading is stored with duplicate protection.
7. The alert engine evaluates applicable rules.
8. If an alert state changes, an event is created.
9. A webhook delivery job is dispatched.
10. The webhook is signed and delivered.
11. Delivery attempts and their results are recorded.

This approach keeps the ingestion API responsive while moving processing and external HTTP requests into background jobs.

---

## Multi-Tenancy Strategy

Each organization operates as an independent tenant. Data belonging to one tenant must never be accessible or inferable by another tenant.

### Tenant Resolution

Two authentication paths are implemented.

**Dashboard API**

1. The user authenticates through Laravel Sanctum.
2. The request provides an `X-Tenant-ID` header.
3. `ResolveTenant` middleware identifies the requested tenant.
4. The middleware verifies that the authenticated user belongs to that tenant.
5. Subsequent operations execute within the resolved tenant context.

**Sensor Ingestion API**

1. A sensor sends its API key with the request.
2. The `SensorApiKeyAuth` middleware authenticates the key.
3. The stored hashed key is checked.
4. The associated tenant and sensor context are resolved.
5. The requested sensor must belong to the tenant associated with the key.

### Tenant Isolation Enforcement

Tenant isolation is enforced across:

- Database queries.
- Authorization checks.
- Business logic.
- Resource ownership validation.
- Queue jobs.
- Scheduled jobs.

### Cross-Tenant Access Protection

Requests attempting to access another tenant's resources return:

```http
404 Not Found
```

This avoids revealing whether another tenant's resource exists.

### Background Job Isolation

Tenant context is explicitly available to background processing. Jobs must not rely on temporary request state or assume that the currently authenticated user will exist in a queue worker.

---

## Alert Engine & State Management

The alert engine evaluates incoming readings against tenant-configured rules.

### Alert Rule Configuration

Each rule contains:

- Sensor.
- Comparison condition (`>` or `<`).
- Threshold.
- Duration in minutes.

Example:

```json
{
  "sensor_id": "fridge-01",
  "condition": ">",
  "threshold": 8,
  "duration_minutes": 10
}
```

### Alert State Machine

```mermaid
stateDiagram-v2
    [*] --> OK
    OK --> ALERTING: Condition holds for configured duration
    ALERTING --> RESOLVED: Reading returns to normal
    RESOLVED --> ALERTING: Condition is violated again
```

### State Descriptions

| State | Description |
|---|---|
| `OK` | Sensor readings satisfy the configured rule. |
| `ALERTING` | The configured condition has remained true for the required duration. |
| `RESOLVED` | The condition is no longer violated. |

### Alert Event Behavior

- A transition from `OK` to `ALERTING` creates an `alert.triggered` event.
- A transition from `ALERTING` to `RESOLVED` creates an `alert.resolved` event.
- Additional violating readings while already `ALERTING` do not generate duplicate trigger events.
- Alert history records the start time, end time, and triggering value.

Reading timestamps, rather than request arrival times, are used when evaluating readings so that out-of-order readings can be handled correctly.

---

## Webhook Delivery & Reliability

The webhook engine delivers notifications to tenant-configured external endpoints.

### Supported Events

| Event | Trigger |
|---|---|
| `alert.triggered` | A rule transitions to `ALERTING`. |
| `alert.resolved` | An alert returns to normal. |
| `sensor.offline` | A sensor exceeds its configured offline threshold. |

### Webhook Payload Example

```json
{
  "id": "evt_01HZX4K9",
  "type": "alert.triggered",
  "created_at": "2026-11-26T19:15:00Z",
  "tenant_id": 12,
  "data": {
    "sensor_id": "fridge-01",
    "rule_id": 4,
    "value": 9.4,
    "threshold": 8
  }
}
```

### Signature Verification

Webhook bodies are signed using HMAC-SHA256 and the endpoint's secret.

The signature is sent through:

```http
X-Signature: <hmac-sha256-signature>
X-Event-Id: <event-id>
X-Timestamp: <unix-timestamp>
```

The receiving application should calculate the HMAC using the exact raw request body and the shared secret, then compare the resulting signature securely.

### Retry Strategy

Failed deliveries, including non-2xx responses and timeouts, are retried using exponential backoff.

Configured retry delays:

| Attempt | Delay |
|---|---:|
| Initial delivery | Immediate |
| Retry 1 | 10 seconds |
| Retry 2 | 30 seconds |
| Retry 3 | 60 seconds |
| Retry 4 | 120 seconds |
| Retry 5 | 300 seconds |

The same event ID is reused across retries so that receiving applications can identify duplicate deliveries.

### Delivery Logging

The system records delivery information, including:

- Event ID.
- Endpoint.
- HTTP status.
- Response code.
- Attempt count.
- Next retry time.
- Last error.

### Failure Isolation

Webhook delivery runs in the queue rather than inside the original API request. This prevents a slow or failing external endpoint from directly blocking sensor ingestion.

### Manual Resend

An Owner can manually request another delivery attempt through:

```http
POST /api/webhook-deliveries/{id}/resend
```

---

## Installation & Setup

### Prerequisites

Install the following before running the application:

- PHP 8.3 or later.
- Composer.
- MySQL 8 or later.
- Redis.
- PHP extensions required by Laravel and the selected database driver.

### 1. Clone the Repository

```bash
git clone <repository-url>
cd cold-chain-alert-engine
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment

```bash
cp .env.example .env
```

Update the database and Redis settings in `.env`.

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Run Database Migrations

```bash
php artisan migrate
```

### 6. Seed the Database

```bash
php artisan db:seed
```

The seeder creates demonstration data for local development and API testing.

---

## Docker-Based Development Setup

The project includes a Docker-based development environment to make local setup and service management easier.

Docker allows the application and its supporting services to run in a consistent containerized environment.

### Start the Docker Environment

From the project root directory:

```bash
docker compose up -d --build
```

### Check Running Containers

```bash
docker compose ps
```

### View Container Logs

```bash
docker compose logs -f
```

### Run Laravel Commands in the Application Container

Use the application service name defined in `docker-compose.yml`:

```bash
docker compose exec <app-service> php artisan migrate
```

Run the database seeder:

```bash
docker compose exec <app-service> php artisan db:seed
```

### Stop the Docker Environment

```bash
docker compose down
```

**Note:** Replace `<app-service>` with the actual Laravel application service name from the project's Docker Compose configuration. Follow the included Docker configuration for the exact service names and environment settings.

---

## Environment Configuration

Configure the following environment variables in your `.env` file.

```env
APP_NAME="Cold Chain Alert Engine"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cold_chain
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=redis

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

**Important:**

- Create the database before running migrations.
- Ensure the Redis service is running.
- Keep `.env` out of version control.
- Never use demonstration credentials or `APP_DEBUG=true` in production.
- Configure any additional application-specific environment variables required by `.env.example`.
- When using Docker, use the service hostnames and configuration defined in the Docker Compose environment rather than assuming the local host settings above.

---

## Database Migration & Seeding

Run:

```bash
php artisan migrate
php artisan db:seed
```

To rebuild the local database from scratch:

```bash
php artisan migrate:fresh --seed
```

**Warning:** `migrate:fresh` drops existing tables and should only be used in a disposable development or testing database.

### Demonstration Credentials

The database seeder provides the following local testing accounts:

| Role | Email | Password |
|---|---|---|
| Owner | `owner@demo.com` | `password` |
| Staff | `staff@demo.com` | `password` |

These credentials are for local demonstration only. Change them before using the application in any shared or production environment.

---

## Running the Application

Start each service in a separate terminal when running locally.

### Terminal 1: Laravel API Server

```bash
php artisan serve
```

Default local address:

```text
http://127.0.0.1:8000
```

### Terminal 2: Redis Queue Worker

```bash
php artisan queue:work --tries=6
```

The worker processes queued sensor readings and webhook delivery jobs.

### Terminal 3: Laravel Scheduler

```bash
php artisan schedule:work
```

The scheduler runs scheduled tasks, including sensor offline detection.

For the offline detection command to run automatically, ensure `sensors:check-offline` is registered in Laravel's scheduler configuration.

When running the application through Docker, use the corresponding application container and configured services.

---

## Authentication & Authorization

### User Login

```http
POST /api/login
```

Example request:

```json
{
  "email": "owner@demo.com",
  "password": "password"
}
```

Use the returned Sanctum token for protected endpoints:

```http
Authorization: Bearer <your-token>
X-Tenant-ID: <tenant-id>
Accept: application/json
```

### Role Permissions

| Action | Owner | Staff |
|---|---:|---:|
| Manage sensors | Yes | No |
| Manage alert rules | Yes | No |
| Manage webhook endpoints | Yes | No |
| Manage users | Yes | No |
| View sensors | Yes | Yes |
| View readings | Yes | Yes |
| View alerts | Yes | Yes |
| View delivery logs | Yes | Yes |
| Resend webhook delivery | Yes | No |

Authorization is implemented through Laravel Policies rather than embedding role checks directly inside controllers.

---

## API Reference & Documentation

All endpoints use the `/api` prefix.

### API Documentation

The repository includes a Postman collection:

`Cold_Chain_API.postman_collection.json`

Import the collection into Postman to explore and test the available API endpoints.

The collection provides organized requests for authentication, sensor management, reading ingestion, alert rules, webhook endpoints, alert history, and webhook delivery operations.

### Public / Authentication Endpoints

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/login` | Authenticate a dashboard user |
| POST | `/api/readings` | Submit a sensor reading using a sensor API key |

### Protected Endpoints

These endpoints require Sanctum authentication and the appropriate tenant context.

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/logout` | Logout the authenticated user |
| GET | `/api/user` | Get the current user |
| GET | `/api/sensors` | List tenant sensors |
| POST | `/api/sensors` | Create a sensor (Owner only) |
| GET | `/api/sensors/{id}` | View sensor details |
| PUT | `/api/sensors/{id}` | Update a sensor (Owner only) |
| DELETE | `/api/sensors/{id}` | Delete a sensor (Owner only) |
| GET | `/api/sensors/status` | View sensor status |
| GET | `/api/alert-rules` | List alert rules |
| POST | `/api/alert-rules` | Create an alert rule (Owner only) |
| GET | `/api/webhooks` | List webhook endpoints |
| POST | `/api/webhooks` | Create a webhook endpoint (Owner only) |
| PUT | `/api/webhooks/{id}` | Update a webhook endpoint (Owner only) |
| DELETE | `/api/webhooks/{id}` | Delete a webhook endpoint (Owner only) |
| GET | `/api/alerts` | View alert history |
| GET | `/api/webhook-deliveries` | View webhook delivery logs |
| POST | `/api/webhook-deliveries/{id}/resend` | Resend a webhook delivery (Owner only) |

### Sensor Reading Request Example

```http
POST /api/readings
```

Headers:

```http
Content-Type: application/json
X-API-Key: <sensor-api-key>
Accept: application/json
```

Request body:

```json
{
  "sensor_id": "fridge-01",
  "value": 9.2,
  "timestamp": "2026-11-26T19:05:00Z"
}
```

Expected response:

```http
202 Accepted
```

The response confirms that the request was accepted for background processing. It does not mean that alert evaluation or webhook delivery has already completed.

For complete request and response examples, use the Postman collection included in the repository.

---

## Automated Testing

The project includes automated tests using Laravel's testing framework and PHPUnit.

The test suites cover important application behavior, including authentication, authorization, tenant isolation, sensor ingestion, and webhook-related security and delivery behavior.

### Run All Tests

```bash
php artisan test
```

### Run Individual Test Suites

```bash
php artisan test --filter=AuthAndRbacTest
php artisan test --filter=SensorApiTest
php artisan test --filter=WebhookDeliveryTest
```

### Generate Coverage Report

Coverage reporting requires a compatible coverage driver such as Xdebug or PCOV.

```bash
php artisan test --coverage
```

To generate an HTML report:

```bash
php artisan test --coverage-html=coverage
```

### Important Testing Areas

| Area | What is Tested |
|---|---|
| Authentication | Login and unauthenticated access |
| RBAC | Owner and Staff permissions |
| Tenant Isolation | Cross-tenant access protection |
| Sensor Authentication | Sensor API key validation |
| Reading Ingestion | Reading submission and duplicate protection |
| Webhook Security | SSRF protection and secret visibility |
| Webhook Delivery | Delivery behavior and failure handling |
| Webhook Retry | Retry behavior after unsuccessful delivery |

### Reported Test Results

| Metric | Reported Result |
|---|---:|
| Tests passed | 15 |
| Assertions | 20 |
| Execution time | Approximately 35 seconds |
| Code coverage | 25.2% |

### Test Suites

| Test Suite | Focus Areas |
|---|---|
| `AuthAndRbacTest` | Login, unauthenticated access, role permissions, tenant header |
| `SensorApiTest` | Cross-tenant access protection, sensor status |
| `WebhookDeliveryTest` | Sensor API key authentication, SSRF protection, secret visibility, webhook-related behavior |

### Coverage Highlights

| Component | Reported Coverage |
|---|---:|
| ResolveTenant / SensorApiKeyAuth middleware | 85%+ |
| Login / StoreSensor / StoreWebhook Form Requests | 100% |
| SSRF Protection (`SsrfGuard`) | 81.8% |
| Policies | 37.5% |

For detailed test scenarios and expected results, see [`TEST_CASES.md`](./TEST_CASES.md).

---

## Sensor Simulator

A command-line sensor simulator is included to generate sample readings and exercise the ingestion pipeline without requiring physical sensor hardware.

### Run the Simulator

```bash
php artisan simulate:readings --sensor=fridge-01 --count=15 --interval=2
```

### Available Options

| Option | Description | Default |
|---|---|---|
| `--sensor` | Sensor identifier | `fridge-01` |
| `--count` | Number of readings | `10` |
| `--interval` | Delay between readings in seconds | `2` |
| `--key` | Sensor API key | `test-secret-key-123` |

Example:

```bash
php artisan simulate:readings \
    --sensor=fridge-01 \
    --count=15 \
    --interval=2
```

The simulator sends readings through the sensor ingestion flow. It can be used to demonstrate request acceptance, background processing, and alert evaluation.

Use a valid seeded sensor and its corresponding API key.

---

## Mock Webhook Receiver

A mock webhook receiver is included for local development and integration testing.

It simulates an external service receiving webhook events from the Cold-Chain Alert Engine.

### Main Responsibilities

- Receive incoming webhook POST requests.
- Inspect webhook request headers and payloads.
- Verify the HMAC-SHA256 signature using the configured shared secret.
- Validate the signature against the exact raw request body.
- Inspect event IDs and timestamps.
- Help verify successful webhook delivery and signature correctness.

### Signature Verification Flow

```mermaid
flowchart TD
    A[Webhook Request Received] --> B[Read Raw Request Body]
    B --> C[Extract X-Signature Header]
    C --> D[Calculate HMAC-SHA256]
    D --> E{Signatures Match?}
    E -->|Yes| F[Accept Verified Event]
    E -->|No| G[Reject Invalid Signature]
```

### Testing the Webhook Integration

1. Configure a webhook endpoint in the application.
2. Use the mock receiver as the destination URL.
3. Configure the same shared secret on both sides.
4. Trigger an alert state transition using a sensor reading.
5. Inspect the incoming request in the mock receiver.
6. Verify the HMAC-SHA256 signature.
7. Check the webhook delivery log for the result.

This allows the complete reading-to-alert-to-webhook workflow to be demonstrated without depending on a real third-party service.

---

## Project Structure

The application follows Laravel's standard structure with dedicated controllers, middleware, jobs, models, policies, and services.

```text
app/
├── Console/
│   └── Commands/
│       ├── CheckSensorOffline.php
│       └── SimulateSensorReadings.php
│
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       ├── AlertController.php
│   │       ├── AlertRuleController.php
│   │       ├── AuthController.php
│   │       ├── ReadingController.php
│   │       ├── SensorController.php
│   │       ├── WebhookDeliveryController.php
│   │       └── WebhookEndpointController.php
│   │
│   ├── Middleware/
│   │   ├── ResolveTenant.php
│   │   └── SensorApiKeyAuth.php
│   │
│   └── Requests/
│
├── Jobs/
│   ├── DeliverWebhook.php
│   └── ProcessSensorReading.php
│
├── Models/
├── Policies/
├── Providers/
│   └── AppServiceProvider.php
│
└── Services/
    ├── AlertEngineService.php
    └── SsrfGuard.php

routes/
├── api.php
└── console.php

tests/
└── Feature/
    ├── AuthAndRbacTest.php
    ├── SensorApiTest.php
    └── WebhookDeliveryTest.php

Cold_Chain_API.postman_collection.json
TEST_CASES.md
README.md
docker-compose.yml
```

---

## Security Considerations

The implementation addresses the main security requirements of the assessment.

| Security Requirement | Implementation |
|---|---|
| User authentication | Laravel Sanctum |
| Sensor authentication | API key authentication |
| API key storage | SHA-256 hashed keys |
| Role-based access | Laravel Policies |
| Tenant isolation | Tenant middleware and scoped access |
| Cross-tenant access | Returns `404 Not Found` |
| Input validation | Laravel Form Requests |
| Mass assignment protection | Explicitly controlled model attributes |
| Webhook signing | HMAC-SHA256 |
| Secret protection | Webhook secrets excluded from normal API responses |
| SSRF protection | Blocks localhost, private IP destinations, and non-HTTP schemes |
| Rate limiting | Endpoint-specific limits |
| Error handling | Safe JSON error responses |

Webhook URL validation is particularly important because the application sends outbound HTTP requests to tenant-configured destinations.

Local testing destinations may be permitted through an explicit development-only configuration. Such exceptions should never be enabled in production.

---

## Performance Considerations

The system is designed to avoid unnecessary processing during sensor ingestion and reporting.

Key considerations include:

1. **Asynchronous Processing:** Sensor readings are queued instead of performing full alert evaluation inside the HTTP request.
2. **Database Indexing:** Unique constraints and indexes support duplicate prevention and common query paths.
3. **Paginated APIs:** List endpoints return paginated results rather than loading entire datasets.
4. **Query Optimization:** Eager loading and optimized queries help avoid N+1 problems.
5. **Efficient Rule Evaluation:** The application avoids loading all historical readings into memory when evaluating rules.
6. **Queue-Based Webhooks:** External endpoint latency does not directly block the ingestion request.
7. **Rate Limiting:** Protects ingestion and authentication endpoints from excessive requests.

---

## Design Decisions & Trade-offs

### 1. Laravel Instead of NestJS

Laravel was selected because the assignment explicitly permits Laravel or NestJS. Laravel provides integrated solutions for authentication, authorization, database management, validation, scheduling, and queues.

### 2. Shared Database with Tenant Scoping

A shared relational database was selected instead of maintaining a separate database for every tenant.

**Trade-off:** This simplifies deployment and maintenance, but requires strict tenant scoping throughout database queries, authorization, business logic, and background jobs.

### 3. Redis-Based Queue Processing

Laravel Queues with Redis are used for sensor processing and webhook delivery.

**Trade-off:** Queue workers introduce additional infrastructure and operational requirements, but prevent long-running processing and external HTTP requests from blocking API responses.

### 4. Hashed Sensor API Keys

Sensor API keys are stored as SHA-256 hashes rather than plaintext values.

**Trade-off:** The original key cannot be retrieved from storage, so it must be securely provided when first generated.

### 5. State-Based Alert Events

Webhooks are dispatched when an alert changes state rather than for every incoming reading.

**Trade-off:** This requires maintaining alert state, but significantly reduces duplicate notifications and unnecessary webhook traffic.

### 6. Exponential Backoff

Webhook failures are retried with increasing delays.

**Trade-off:** Failed notifications may take longer to reach the receiving system, but increasing the retry interval reduces unnecessary requests to temporarily unavailable endpoints.

### 7. Paginated Reporting

Reporting endpoints use pagination rather than returning every record.

**Trade-off:** Clients need to request additional pages, but database and application memory usage remain more manageable as data grows.

### 8. Docker-Based Development

Docker is used to provide a consistent development environment and simplify running the application's supporting services.

**Trade-off:** Containers introduce configuration and resource overhead, but reduce differences between development environments and make service setup more repeatable.

---

## Known Limitations

This project is an assessment implementation. The following areas should be considered before operating it as a real production service:

- Production deployment and infrastructure configuration are not included as assessment deliverables.
- Queue workers and scheduler processes must be managed by the deployment environment.
- Production monitoring, centralized logging, backups, and operational alerting require additional infrastructure.
- Webhook receivers should implement idempotency using the event ID.
- Production webhook URL validation should account for DNS resolution, private-address resolution, and redirect behavior to mitigate SSRF risks.
- Automated test coverage can be expanded further, particularly for concurrent processing and additional edge cases.

---

## Submission Resources

### Postman Collection

The repository includes a Postman collection containing API requests for testing the application.

[View Cold Chain API Postman Collection](./Cold_Chain_API.postman_collection.json)

### Test Documentation

Detailed test cases and expected results are documented separately.

[View Test Cases](./TEST_CASES.md)

### Development and Testing Utilities

The repository also includes:

- Docker Compose configuration for the development environment.
- Automated test suites.
- A sensor reading simulator.
- A mock webhook receiver for HMAC-SHA256 signature verification.

### Demonstration Video

A 5–10 minute demonstration should cover:

1. Overall system architecture.
2. Docker-based development setup.
3. Tenant isolation strategy.
4. Authentication and role-based access control.
5. Sensor reading ingestion.
6. Alert-state transitions.
7. Signed webhook delivery and signature verification.
8. Webhook retry behavior.
9. Automated test execution.
10. Sensor simulator and reporting features.

### Submission Details

This project is prepared for the **Inforisen Technical Assessment — Cold-Chain Alert Engine**.

**Submission deadline:** December 2, 2026, 9:00 AM (Bangladesh Time)

**Submission email:** hr@inforisen.com

Required submission items:

- GitHub repository link.
- README documentation.
- Postman collection or API usage examples.
- Demonstration video link.

---

## Author

**Mahmudul Hasan**

Backend Engineering: Laravel, PHP, REST APIs, Multi-Tenancy, Authentication, Queues, and Webhook Reliability.

---

## License

The Laravel framework is open-source software licensed under the [MIT License](https://opensource.org/licenses/MIT).

This project's application code is provided for technical assessment and demonstration purposes.
# Manual Test Cases - Cold Chain Alert Engine

## 1. Authentication & RBAC

| # | Test Case | Method | Endpoint | Expected | Status |
|---|-----------|--------|----------|----------|--------|
| 1.1 | Owner login | POST | /api/login | 200 + token | ✅ |
| 1.2 | Staff login | POST | /api/login | 200 + token | ✅ |
| 1.3 | Invalid credentials | POST | /api/login | 401 | ✅ |
| 1.4 | Missing token | GET | /api/sensors | 401 | ✅ |
| 1.5 | Owner creates sensor | POST | /api/sensors | 201 | ✅ |
| 1.6 | Staff creates sensor | POST | /api/sensors | 403 | ✅ |
| 1.7 | Staff views sensors | GET | /api/sensors | 200 | ✅ |

## 2. Multi-Tenancy

| # | Test Case | Expected | Status |
|---|-----------|----------|--------|
| 2.1 | Missing X-Tenant-ID | 400 | ✅ |
| 2.2 | Cross-tenant access | 404 (not 403) | ✅ |
| 2.3 | Invalid tenant ID | 404 | ✅ |

## 3. Sensor Reading Ingestion

| # | Test Case | Expected | Status |
|---|-----------|----------|--------|
| 3.1 | Valid reading with API key | 202 Accepted | ✅ |
| 3.2 | Missing API key | 401 | ✅ |
| 3.3 | Invalid API key | 401 | ✅ |
| 3.4 | Duplicate (sensor_id + timestamp) | 202 (ignored in DB) | ✅ |
| 3.5 | Future timestamp | 422 | ✅ |
| 3.6 | Rate limit exceeded (61st req) | 429 | ✅ |

## 4. Alert Engine

| # | Test Case | Expected | Status |
|---|-----------|----------|--------|
| 4.1 | Value > threshold | alert.triggered webhook | ✅ |
| 4.2 | Value < threshold after alert | alert.resolved webhook | ✅ |
| 4.3 | Same state repeated | No duplicate webhook | ✅ |

## 5. Webhook Engine

| # | Test Case | Expected | Status |
|---|-----------|----------|--------|
| 5.1 | HMAC signature present | X-Signature header | ✅ |
| 5.2 | Delivery log created | webhook_deliveries row | ✅ |
| 5.3 | Manual resend | 202 + new delivery | ✅ |
| 5.4 | SSRF: localhost blocked | 422 | ✅ |
| 5.5 | SSRF: private IP blocked | 422 | ✅ |
| 5.6 | Secret hidden in API response | Not in JSON | ✅ |

## 6. Scheduled Tasks

| # | Test Case | Expected | Status |
|---|-----------|----------|--------|
| 6.1 | Offline sensor detection | sensor.offline webhook | ✅ |
| 6.2 | Duplicate prevention | Only 1 event per window | ✅ |

## 7. Automated Tests (PHPUnit)

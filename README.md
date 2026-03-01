# EventFlow - Technical Assessment

Laravel application that ingests webhook events, processes them asynchronously through a resilient pipeline, and exposes an open Filament admin panel for monitoring and scoring-rule management.

## Stack

- PHP 8.5
- Laravel 12
- Filament 5
- MySQL 8.4 (via Sail)
- Redis (queue/cache via Sail)
- Pest for testing

## Local Setup (Laravel Sail)

1. Install dependencies:

```bash
composer install
npm install
cp .env.example .env
```

2. Start containers:

```bash
./vendor/bin/sail up -d
```

3. Bootstrap application:

```bash
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
```

4. Start queue worker (required for async pipeline in normal runtime):

```bash
./vendor/bin/sail artisan queue:work --queue=pipeline,priority,standard,batch --tries=3
```

5. Optional frontend dev server:

```bash
npm run dev
```

## Octane (FrankenPHP) in Sail

This project is configured to run with Laravel Octane + FrankenPHP inside Sail.

- `laravel/octane` is installed.
- `compose.yaml` sets `SUPERVISOR_PHP_COMMAND` to start `artisan octane:start --server=frankenphp`.
- `.env` includes `OCTANE_SERVER=frankenphp`.

After changing Sail/Octane configuration, restart containers:

```bash
./vendor/bin/sail down
./vendor/bin/sail up -d
```

Verify Octane is active:

```bash
./vendor/bin/sail artisan octane:status --no-interaction
```

Expected output:

```text
INFO  Octane server is running.
```

Quick load test example (same profile used in this assessment):

```bash
wrk -t8 -c256 -d5m --latency -s /home/ps/projects/eventflow/wrk-webhooks.lua http://localhost
```

## Stresstest/Performance
I spent the first hour developing the functionality. Then I spent the rest of my knowledge optimizing for the millons of requests.


Some tests that I run are with the wrk tool, I created a lua script to send the different payloads to the webhook endpoint and I run it with 8 threads and 256 concurrent connections for 5 minutes. The results are the following:

Baseline test (before Octane/FrankenPHP):

![Baseline wrk test](documentation/wrk_first_test.png)
I tested the maximum requests for 5 minutes. After the first ones, all of them failed. 99%failure rate

Test with Octane + FrankenPHP:

![Octane FrankenPHP wrk test](documentation/wrk_franken.png)


Which means that under identical load conditions (8 threads, 256 connections, 5 minutes), average latency decreased from ~1.05s to ~222ms, while throughput increased from ~89 requests/sec to ~1,149 requests/sec, eliminating timeouts and significantly improving ingestion performance.
## Main Endpoints

- `POST /api/webhooks/{source}`
  - Supported sources: `forms`, `payments`, `status`
  - Returns `200 OK` with acceptance payload
- `POST /api/enrichment/mock`
  - Mock enrichment endpoint used by enrichment client
  - Simulates intermittent failures, timeouts, and rate limiting

## Example Webhook Payloads

### 1) forms

```json
{
  "submission_id": "sub-123",
  "submitted_at": "2026-03-01T10:15:00Z",
  "form_id": "contact-us",
  "fields": {
    "email": "person@example.com",
    "name": "Jane Doe"
  }
}
```

### 2) payments

```json
{
  "payment_id": "pay-9001",
  "occurred_at": "2026-03-01T12:00:00Z",
  "amount": 199.99,
  "currency": "USD",
  "customer": {
    "id": "cus-77",
    "email": "payer@example.com"
  },
  "status": "succeeded"
}
```

### 3) status

```json
{
  "notification_id": "not-44",
  "entity_id": "shipment-88",
  "state": "delivered",
  "changed_at": "2026-03-01T14:00:00Z",
  "metadata": {
    "carrier": "ups"
  }
}
```

## Processing Pipeline

Jobs are intentionally separated:

1. `NormalizeEventJob`
   - Validates payload by source format
   - Normalizes into internal shape
   - Invalid events are persisted and marked `failed` with error details
2. `EnrichEventJob`
   - Calls enrichment API through `EnrichmentClient`
   - Retry/backoff policy + queue rate limiting (`100 req/min`)
   - Falls back gracefully if enrichment remains unavailable
3. `ScoreAndRouteEventJob`
   - Applies DB-driven scoring rules
   - Score clamped to 0-100
   - Routes to `priority`, `standard`, or `batch`
4. `FinalizeEventJob`
   - Marks event `completed`

Lifecycle states:

`received -> processing -> enriched -> scored -> routed -> completed` (or `failed`)

All transitions are written to `event_state_transitions`.

## Admin Panel (No Authentication)

Filament panel is intentionally open (per assignment):

- URL: `http://localhost/admin`
- Dashboard:
  - Processed today (status summary)
  - Failure rate
- Events:
  - Filter by source, status, score range, date range
  - Search by event UUID / external ID
  - Event detail includes payloads, enrichment, score breakdown, and state history
- Scoring Rules:
  - Full CRUD
  - Priority + active toggle

## Database Design and Indexing Rationale

### Tables

- `events`
  - Stores raw payload, normalized payload, enrichment result, score details, and lifecycle status
  - Includes dedup fields (`source`, `external_event_id`, `payload_hash`)
- `event_state_transitions`
  - Immutable audit trail for lifecycle transitions
- `scoring_rules`
  - Configurable scoring rules editable from admin panel

### Key Indexes

On `events`:

- Unique `(source, external_event_id)` for source-native idempotency
- Unique `(source, payload_hash)` for hash-based duplicate protection fallback
- `(source, status, occurred_at)` for source/status/date operations
- `(status, score, occurred_at)` for operational filtering and score-band queries
- `(source, occurred_at)` and `(occurred_at)` for time-windowed source analytics

On `event_state_transitions`:

- `(event_id, transitioned_at)` for efficient event timeline reads

On `scoring_rules`:

- `(is_active, priority)` for fast active-rule evaluation order

## Running Tests

```bash
php artisan test --compact
```
Besides with the pest tests I do recommend running load tests with wrk
```bash
wrk -t8 -c256 -d5m --latency -s wrk-webhooks.lua http://localhost
```


## What I Would Do With More Time

- Analyze write performance on database
- Integrate part of the pipeline with a serverless function like cloudflare workers
- Add metrics and tracing (queue latency, enrichment error rates, per-source throughput).
- Implement an event-driven distributed pipeline.
- Refactor the whole application to use Event as a Sport Events which I guess was the original thought of the exercise instead of general events.


## Other projects that intersect with the interests of this exercise are:
### On [Tú Futuro en Orden](https://tufuturoenorden.com)
- I did the exact requirement of receiving webhooks with different formats; specifically you can register an expense using whatsapp and telegram. So there I created two webhooks one for each one and created an interface for the voice notes, images and text messages, I normalized their payload to only use one processor.
- I also use queues and jobs asyncronously for the user messages, if I receive some message at the same time the webhook just responds successful, and I process the message with AI and OCR.
- I used EventSourcing architecture which can help to enrich the original messages with more data, like currently tagging an expense automatically.

### On my other project [Operia](https://operia.mx)
- I have an scheduler that runs every 3 hours to download the certified invoices from the SAT (Mexican tax authority) and process them, I use queues to process them asynchronously and I have a retry policy for the failed ones.

I can give you a code tour on any of those projects if you want to see how I manage that in a real production environment.

## Author
[José Palazuelos](https://josepalazuelos.com)

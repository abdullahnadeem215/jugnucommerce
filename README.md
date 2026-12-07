<div align="center">
  <img src="https://capsule-render.vercel.app/api?type=waving&color=0:14532d,50:16a34a,100:22c55e&height=240&section=header&text=Smart%20Commerce&fontSize=42&fontColor=ffffff&fontAlignY=42&desc=PHP%20Storefront%20%7C%20PostgreSQL%20%7C%20Vanilla%20JavaScript&descAlignY=60&descSize=16&descColor=d1fae5&animation=fadeIn" alt="Smart Commerce - PHP storefront, PostgreSQL, and Vanilla JavaScript" />
</div>

<p align="center">A mobile-first storefront with a database-backed shopping assistant.</p>

## What is included

- Home, category and searchable product listings, product details and reviews, guest/member carts, checkout, order history/details, profile, login/register, a not-found page, and a role-protected admin panel.
- Session authentication, password hashing, CSRF tokens, secure session cookies, parameterized PDO queries, security headers, user-scoped orders, and transaction-locked stock decrement at checkout.
- PostgreSQL schema/search indexes and repeatable starter data: 8 categories, 40 products, three demo accounts, reviews, and two historical orders.
- Jugnu chat history, guest signed cookie, rolling history summary, per-user/IP rate limiting, a commerce scope guard, relevant product/customer context, validated shopping actions, and provider failover/circuit breakers.
- Docker local setup, Render config, PHPUnit unit/integration tests, and an API smoke-test script.

## Architecture

```text
Browser (HTML/CSS/ES modules)
  ├─ Store pages, cart and accessible Jugnu widget
  └─ Same-origin JSON requests + session cookie + CSRF header
       ↓
public/index.php → src/bootstrap.php → Router
  ├─ Controllers → PDO/PostgreSQL
  │    ├─ Products, categories, users, carts, orders, admin
  │    └─ Jugnu context + memory + scope checks + validated actions
  └─ Jugnu LlmRouter → configurable Groq / Gemini / OpenRouter adapters
       └─ Provider errors stay server-side; DB-backed fallback when keys are absent
```

## Local development

Requirements: PHP 8.2+ with `pdo_pgsql`, `curl`, and `mbstring`; Composer; Docker Desktop (or a local PostgreSQL 14+ server).

1. Copy `.env.example` to `.env` if it is not already present. Set a unique `APP_SECRET` and local database details. API-key fields can remain blank for mock-provider mode.
2. Start the local stack:

   ```powershell
   docker compose up --build
   ```

   The site is at `http://localhost:8080`. PostgreSQL initializes from `database/schema.sql` and `database/seed.sql` on the first database-volume start. The compose service maps the app to port 8080.

3. If you change the schema or need to reseed an existing database, run:

   ```powershell
   Get-Content -Raw database\schema.sql | docker compose exec -T db psql -U postgres -d smart_commerce
   Get-Content -Raw database\seed.sql | docker compose exec -T db psql -U postgres -d smart_commerce
   ```

4. To serve PHP directly on the host instead, point `.env` at a running local Postgres instance and run:

   ```powershell
   composer install
   composer serve
   ```

   The local server listens on `http://127.0.0.1:8080`; its router serves the HTML shell and static assets.

### Environment variables

| Variable | Purpose |
|---|---|
| `APP_ENV`, `APP_URL` | Environment mode and public URL. Use `production` on Render. |
| `APP_SECRET` | Long random secret for signed guest chat cookies. Replace the sample before deployment. |
| `DATABASE_URL` | PostgreSQL PDO DSN locally, or a `postgresql://...?...sslmode=require` Neon URL in production. URL-embedded credentials are supported. |
| `DATABASE_USER`, `DATABASE_PASSWORD` | Optional PostgreSQL credentials when they are not embedded in `DATABASE_URL`. |
| `OPENROUTER_API_KEY`, `GROQ_API_KEY`, `GEMINI_API_KEY` | Optional server-only provider credentials. Paste each key into `.env` for local use, or Render environment settings for production. Never put keys in frontend files. |
| `OPENROUTER_MODEL`, `GROQ_MODEL`, `GEMINI_MODEL` | Provider model identifiers. The sample config uses free-tier Gemini and OpenRouter models; Groq is unset because its currently listed chat models are metered. |
| `PROVIDER_ORDER` | Comma-separated fallback order; default `gemini,openrouter,groq`. |
| `CURL_CA_BUNDLE` | Optional path to a PEM CA bundle for PHP cURL when the PHP installation has no trusted CA bundle configured. |
| `LLM_TIMEOUT`, `LLM_MAX_RETRIES`, `LLM_MAX_TOKENS` | Provider timeout, maximum attempts per provider, and output cap. |
| `JUGNU_HISTORY_TURNS`, `JUGNU_TOKEN_BUDGET`, `JUGNU_RATE_LIMIT` | Conversation context and per-minute message limits. |

With no complete provider key/model pair, the app logs no provider request and uses its DB-backed mock mode for product, policy, cart, and order help. To enable live replies, add API keys for Gemini or OpenRouter in `.env`; their model IDs are prefilled. Free-tier availability and limits can change. To use Groq, choose a currently available model and add its API key; Groq models may incur usage charges.

## Demo accounts

All demo accounts are created by `database/seed.sql`:

- Customer: `ayesha@example.com` / `Demo123!`
- Customer: `hamza@example.com` / `Demo123!`
- Administrator: `admin@example.com` / `Admin123!`

Change or remove these accounts before exposing a seeded database publicly.

## Tests and checks

Install development dependencies and run the test suite:

```powershell
composer install
composer test
```

Scope-guard, provider-failover, and password checks run without a database. PostgreSQL integration tests (ContextBuilder isolation, memory summarization, and checkout transaction/stock behavior) are skipped unless `TEST_DATABASE_URL` is set to a disposable PostgreSQL test database; optional credentials are `TEST_DATABASE_USER` and `TEST_DATABASE_PASSWORD`. The integration tests create temporary tables in that connection, but use a dedicated test database regardless.

Run end-to-end JSON smoke checks against a running, freshly seeded app:

```powershell
php tests/smoke.php http://localhost:8080
```

The script checks health, product browsing, guest cart and Jugnu, guest-cart merge at registration, checkout, order history/detail, authenticated Jugnu, logout, and login.

### Browser checklist

The included implementation uses no frontend framework or inline scripts. If Playwright/browser automation is not available in the environment, verify manually:

1. Open `/` at 360 px and 1280 px; confirm the header, hero, category tiles and product cards fit without horizontal page overflow.
2. Open a product, add it to the cart, update quantity, proceed through the mock card flow, and check confirmation and order history.
3. Open Jugnu, try a suggestion, send with Enter, insert a newline with Shift+Enter, clear chat, close with Escape, then navigate and confirm the open state/history persists.
4. Sign in as the admin and add/edit/hide a product; update a demo order status.
5. Check browser console and network panel for JavaScript errors and failed same-origin API requests.

## Free deployment: Neon + Render

1. Create a Neon project and database. Copy its **pooled** connection URL, including `sslmode=require`.
2. Run the schema and starter data against Neon (for example with `psql`):

   ```sh
   psql "$DATABASE_URL" -f database/schema.sql
   psql "$DATABASE_URL" -f database/seed.sql
   ```

3. Push this project to GitHub.
4. In Render, create a Web Service from the repository and select the included Dockerfile. The checked-in `render.yaml` selects the free plan and sets `/api/health` as the health check.
5. Set Render environment variables: `APP_ENV=production`, a strong `APP_SECRET`, Neon `DATABASE_URL`, and any desired API keys, model IDs and `PROVIDER_ORDER`. If your Neon URL does not include credentials, also set `DATABASE_USER` and `DATABASE_PASSWORD`. Keep the three API keys in Render's environment settings, not Git.
6. Deploy and wait for `/api/health` to return `{"status":"ok","service":"smart-commerce"}`.

Render's free web service can sleep while idle and have a cold start on the first request. The storefront shows an accessible skeleton/loading state while data loads; allow a little extra time after the service wakes. The free tier and Neon quotas/availability may change.

## Known limitations

- Card checkout is a mock authorization only. No card details are collected and no payment is processed.
- This starter does not send emails, connect to a carrier, or implement an external returns workflow. Delivery and return policy copy is informational.
- Rolling chat summaries are compact extracts of older messages, not model-generated summaries. User history is retained for 30 days by the lookup policy; expired chat rows can be removed with a scheduled database cleanup if desired.
- Product imagery uses remote Unsplash URLs and therefore needs an internet connection.
- The admin panel is intentionally basic and should be paired with stronger operational controls before a public commercial launch.

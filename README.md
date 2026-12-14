# CheckYourKYC

Multi-provider KYC / GST aggregation SaaS — **one unified API** (PAN, GSTIN, company, bank account and 20+ more) plus a **guided five-step client KYC onboarding flow**, with failover routing, signed webhooks, prepaid wallet billing and a full admin console.

- **Site:** https://checkyourkyc.in/
- **Stack:** Laravel 11 · MySQL 8 · Redis + Horizon (production) · Fortify + Sanctum · spatie/laravel-permission · Blade + Tailwind + Alpine · PHPUnit · HMAC-SHA256 webhooks
- **Branding:** CheckYourKYC · support@checkyourkyc.in · BSI Business Park H-Block 160, 3rd Floor, 302, Sector-63, Noida UP 201301

## Feature map

| Area | Highlights |
|---|---|
| Marketing | Landing page, `/pricing`, `/docs` API reference with request/response examples |
| Client onboarding | 5-step wizard (business → directors → documents → consent → review), status timeline, query/resubmit, admin review queue with audit trail |
| Customer dashboard | Catalogue, docs, API playground, keys, wallet, transactions + CSV, analytics, webhooks, team, support, account |
| Gateway API | `POST /v1/…` bearer auth, unified envelope, Idempotency-Key, per-call INR pricing, rate limits |
| Admin console | Providers, catalogue, mappings, routing, pricing ladder, customers, wallets, refunds, logs, analytics, onboarding reviews, team, settings — every state change audited |

## Production deployment

Built assets (`public/build`) are **committed to this repository**, so a deploy does not need Node — only:

```bash
git pull
composer install --no-dev --optimize-autoloader
cp .env.example .env          # then set DB_*, APP_URL=https://checkyourkyc.in
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force   # optional demo data
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

If you prefer to build assets yourself instead of using the committed bundle:

```bash
npm ci && npm run build       # writes public/build (also tracked in git)
```

Local development (this sandbox toolchain):

```bash
node tools/php/serve.mjs      # Laravel on :8000 (PHP-WASM)
node tools/php/mailcatcher.mjs
node tools/php/mock-sandbox.mjs
bash tools/php/composer install
tools/php/php vendor/bin/phpunit
```

## Testing

```bash
tools/php/php vendor/bin/phpunit --testdox
```

The suite covers the gateway (auth, billing, idempotency, failover, rate limits), wallet service, RBAC matrix, registration onboarding, admin console, marketing/customer pages and the complete client onboarding journey.

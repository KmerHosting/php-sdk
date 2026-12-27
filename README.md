<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/KmerHosting/php-sdk/main/.github/assets/logo-inline-white.png">
  <img src="https://raw.githubusercontent.com/KmerHosting/php-sdk/main/.github/assets/logo-inline-blue.png" alt="KmerHosting" height="56">
</picture>

# KmerHosting PHP SDK

**Manage your KmerHosting services from PHP.**

[![CI](https://github.com/KmerHosting/php-sdk/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/KmerHosting/php-sdk/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kmerhosting/sdk.svg?logo=packagist&logoColor=white)](https://packagist.org/packages/kmerhosting/sdk)
[![License: Apache-2.0](https://img.shields.io/badge/license-Apache--2.0-blue.svg)](LICENSE)
[![PHP 8.1+](https://img.shields.io/badge/php-8.1%2B-777bb4.svg?logo=php&logoColor=white)](https://www.php.net)

[API reference](https://api.kmerhosting.com/docs) · [Changelog](CHANGELOG.md)

</div>

---

The official PHP client for the [KmerHosting API](https://api.kmerhosting.com/docs). Manage your
KmerHosting services from PHP: domains, DNS, email, hosting, VPS, billing and support. Some actions
stay in the Dashboard on purpose. Needs only `ext-curl` and `ext-json`.

## Install

```bash
composer require kmerhosting/sdk
```

## Use

Create an API key in the Dashboard (Settings, API keys) with the scopes you need, then:

```php
use KmerHosting\Client;

$client = new Client(); // reads KMERHOSTING_API_KEY

$services = $client->services()->all();
$orders = $client->billing()->orders()->all();
$ticket = $client->call('support.tickets.create', body: ['subject' => 'DNS', 'message' => 'Hello']);
$instance = $client->call('lxc.instances.read', ['serviceId' => '8c1f0d4e-...']);
```

- **Typed methods:** `account()`, `services()`, `domains()` (DNS, search), `email()`, `hosting()`,
  `lxc()` (with `usage()` for every VPS), `kvm()` and `billing()`.
- **Every operation:** `$client->call($name, $params, $query, $body)` runs any of the 231 operations
  by its name or `operationId`; `Operations::byTag('billing')` lists them. The full list, with fields
  and scopes, is in the [API reference](https://api.kmerhosting.com/docs).
- **Files:** `$client->callRaw('billing.documents.pdf', ['documentId' => $id])->body` holds the
  bytes as they came.
- **Domain search:** `$client->domains()->search(['example.com', 'example.cm'])` is public, needs no
  key, and takes up to 20 domains, 20 searches a minute per IP.

## Orders and recharges

- **Purchases:** anything paid from the account credit needs the `orders:write` scope, used only from
  the key's allowed IPv4 addresses. `Operations::find($name)->spendsCredit()` tells them apart.
- **Pending orders:** a Shared Hosting purchase or a domain registration or transfer made in the
  Dashboard without enough credit waits 14 days. `billing()->orders()->all()` gives each one with its
  payment link; `billing()->orders()->pay($token)` pays it from the credit.
- **Recharges:** `billing()->recharges()->create(10, 'notchpay')` returns the payment link.
  `retryOf: [$id]` retries failed recharges, `billing()->recharges()->abandon([$id])` drops them.

## Limits

- **Dashboard only:** account security (password, two-step sign-in, sessions, API keys, account
  deletion), free plans, refund requests, payouts, referrals and partner agreements are not in the
  API.
- **Free plans:** ordering a free plan answers `403` with the code `free_plan_dashboard_only`
  (`ApiException::FREE_PLAN_DASHBOARD_ONLY`). Free hosting and a Free VPS can be read, not changed.
- **Quotas:** some operations are capped per account. Past the cap the API answers `429` with the
  code `operation_quota_exceeded`: `RateLimitException::quotaExceeded()` is true and `retryAfter`
  gives the seconds until the quota resets. The SDK does not retry it.

## Errors and retries

- **Errors:** `ApiException` carries `status`, `code` (such as `insufficient_scope` or
  `insufficient_credit`), the message and `requestId`. A missing path parameter or required field
  throws `InvalidArgumentException` before anything is sent.
- **Retries:** `429`, `502`, `503` and `504` are retried 3 times with backoff, honoring
  `Retry-After`; a change keeps the same idempotency key. A `429` whose `Retry-After` is longer than
  `retryMaxDelay` (60 seconds), or an operation quota, is not retried. `RateLimitException` adds
  `retryAfter`. `maxAttempts: 1` turns retries off.
- **Keys:** kept in memory only, never logged. Requests send `User-Agent: kmerhosting-php/0.6.0`
  (`Client::VERSION`).

## Development

```bash
php tests/ClientTest.php
python3 -I scripts/sync-operations.py openapi/openapi.json src/operations.json
```

The second command regenerates the operation table from the OpenAPI copy; CI checks that it is up
to date.

## License

[Apache License 2.0](LICENSE). KmerHosting trademarks are not granted by the license.

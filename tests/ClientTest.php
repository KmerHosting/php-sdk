<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/ApiException.php';
require_once __DIR__ . '/../src/RateLimitException.php';
require_once __DIR__ . '/../src/RawResponse.php';
require_once __DIR__ . '/../src/Operation.php';
require_once __DIR__ . '/../src/Operations.php';
require_once __DIR__ . '/../src/Client.php';

use KmerHosting\ApiException;
use KmerHosting\Client;
use KmerHosting\Operations;
use KmerHosting\RateLimitException;

$id = '22222222-2222-4222-8222-222222222222';
$recordId = '33333333-3333-4333-8333-333333333333';
$requests = [];
$transport = static function (string $method, string $path, ?array $body, array $headers, ?string $idempotencyKey) use (&$requests): array {
    $requests[] = compact('method', 'path', 'body', 'headers', 'idempotencyKey');
    return ['status' => $method === 'GET' ? 200 : 202, 'body' => ['data' => ['ok' => true], 'request_id' => 'test']];
};

$client = new Client('kh_live_test', 'https://example.test/', 30, $transport);
$calls = [
    ['account.get', 'GET', '/v1/account', static fn () => $client->account()->get(), null],
    ['account.apiUsage', 'GET', '/v1/account/api-usage', static fn () => $client->account()->apiUsage(), null],
    ['services.all', 'GET', '/v1/services', static fn () => $client->services()->all(), null],
    ['services.get', 'GET', "/v1/services/{$id}", static fn () => $client->services()->get($id), null],
    ['domains.all', 'GET', '/v1/domains', static fn () => $client->domains()->all(), null],
    ['domains.get', 'GET', "/v1/domains/{$id}", static fn () => $client->domains()->get($id), null],
    ['domains.dns.all', 'GET', "/v1/domains/{$id}/dns", static fn () => $client->domains()->dns()->all($id), null],
    ['domains.dns.create', 'POST', "/v1/domains/{$id}/dns", static fn () => $client->domains()->dns()->create($id, ['type' => 'A'], 'dns-create-1'), ['type' => 'A']],
    ['domains.dns.update', 'PUT', "/v1/domains/{$id}/dns/{$recordId}", static fn () => $client->domains()->dns()->update($id, $recordId, ['content' => '192.0.2.1'], 'dns-update-1'), ['content' => '192.0.2.1']],
    ['domains.dns.delete', 'DELETE', "/v1/domains/{$id}/dns/{$recordId}", static fn () => $client->domains()->dns()->delete($id, $recordId, 'dns-delete-1'), null],
    ['domains.setAutoRenew', 'PUT', "/v1/domains/{$id}/auto-renew", static fn () => $client->domains()->setAutoRenew($id, true, 'domain-renew-1'), ['enabled' => true]],
    ['domains.setNameservers', 'PUT', "/v1/domains/{$id}/nameservers", static fn () => $client->domains()->setNameservers($id, ['ns1.example.test', 'ns2.example.test'], 'domain-ns-1'), ['nameServers' => ['ns1.example.test', 'ns2.example.test']],],
    ['email.all', 'GET', '/v1/email/services', static fn () => $client->email()->all(), null],
    ['email.provision', 'POST', "/v1/email/services/{$id}/provision", static fn () => $client->email()->provision($id, 'email-provision-1'), []],
    ['email.syncDns', 'POST', "/v1/email/services/{$id}/dns/sync", static fn () => $client->email()->syncDns($id, 'email-sync-1'), []],
    ['hosting.all', 'GET', '/v1/hosting/services', static fn () => $client->hosting()->all(), null],
    ['hosting.stats', 'GET', "/v1/hosting/services/{$id}/stats", static fn () => $client->hosting()->stats($id), null],
    ['hosting.panel', 'POST', "/v1/hosting/services/{$id}/panel-access", static fn () => $client->hosting()->createPanelAccess($id, 'filemanager', 'hosting-panel-1'), ['target' => 'filemanager']],
    ['lxc.all', 'GET', '/v1/lxc/instances', static fn () => $client->lxc()->all(), null],
    ['lxc.get', 'GET', "/v1/lxc/instances/{$id}", static fn () => $client->lxc()->get($id), null],
    ['lxc.metrics', 'GET', "/v1/lxc/instances/{$id}/metrics", static fn () => $client->lxc()->metrics($id), null],
    ['lxc.action', 'POST', "/v1/lxc/instances/{$id}/actions", static fn () => $client->lxc()->action($id, 'restart', 'lxc-action-1'), ['action' => 'restart']],
    ['lxc.snapshots.list', 'GET', "/v1/lxc/instances/{$id}/snapshots", static fn () => $client->lxc()->listSnapshots($id), null],
    ['lxc.snapshots.mutate', 'POST', "/v1/lxc/instances/{$id}/snapshots", static fn () => $client->lxc()->snapshot($id, 'create', 'before-upgrade', 'lxc-snapshot-1'), ['action' => 'create', 'name' => 'before-upgrade']],
    ['lxc.password', 'POST', "/v1/lxc/instances/{$id}/password", static fn () => $client->lxc()->changePassword($id, 'Safe-password-123', 'lxc-password-1'), ['password' => 'Safe-password-123']],
    ['lxc.reinstall', 'POST', "/v1/lxc/instances/{$id}/reinstall", static fn () => $client->lxc()->reinstall($id, 'ubuntu-24.04', 'lxc-reinstall-1'), ['distribution' => 'ubuntu-24.04']],
    ['lxc.terminal', 'POST', "/v1/lxc/instances/{$id}/terminal-ticket", static fn () => $client->lxc()->createTerminalTicket($id, 'lxc-terminal-1'), []],
    ['lxc.auto-renew', 'PUT', "/v1/lxc/instances/{$id}/auto-renew", static fn () => $client->lxc()->setAutoRenew($id, true, 'lxc-auto-renew-1'), ['enabled' => true]],
    ['lxc.billing-period', 'PUT', "/v1/lxc/instances/{$id}/billing-period", static fn () => $client->lxc()->setBillingPeriod($id, 3, 'lxc-billing-1'), ['billingMonths' => 3]],
    ['lxc.usage', 'GET', '/v1/lxc/usage', static fn () => $client->lxc()->usage(), null],
    ['kvm.password', 'POST', "/v1/kvm/instances/{$id}/password", static fn () => $client->kvm()->resetPassword($id, 'Safe-password-123', 'kvm-password-1'), ['password' => 'Safe-password-123']],
    ['kvm.renew', 'POST', "/v1/kvm/instances/{$id}/renew", static fn () => $client->kvm()->renew($id, 3, 'kvm-renew-service-1'), ['billingMonths' => 3]],
    ['kvm.cancel', 'POST', "/v1/kvm/instances/{$id}/cancel", static fn () => $client->kvm()->cancel($id, 'kvm-cancel-1'), []],
    ['kvm.keep', 'POST', "/v1/kvm/instances/{$id}/keep-service", static fn () => $client->kvm()->keepService($id, 'kvm-keep-1'), []],
    ['kvm.rollback', 'POST', "/v1/kvm/instances/{$id}/snapshots/rollback", static fn () => $client->kvm()->snapshots()->rollback($id, $recordId, 'kvm-rollback-1'), ['snapshotId' => $recordId]],
    ['kvm.all', 'GET', '/v1/kvm/instances', static fn () => $client->kvm()->all(), null],
    ['kvm.get', 'GET', "/v1/kvm/instances/{$id}", static fn () => $client->kvm()->get($id), null],
    ['kvm.action', 'POST', "/v1/kvm/instances/{$id}/actions", static fn () => $client->kvm()->action($id, 'restart', 'kvm-action-1'), ['action' => 'restart']],
    ['kvm.autoRenew', 'PUT', "/v1/kvm/instances/{$id}/auto-renew", static fn () => $client->kvm()->setAutoRenew($id, true, 'kvm-renew-1'), ['enabled' => true]],
    ['kvm.snapshots.all', 'GET', "/v1/kvm/instances/{$id}/snapshots", static fn () => $client->kvm()->snapshots()->all($id), null],
    ['kvm.snapshots.create', 'POST', "/v1/kvm/instances/{$id}/snapshots", static fn () => $client->kvm()->snapshots()->create($id, ['name' => 'test', 'description' => 'snapshot'], 'snapshot-create-1'), ['name' => 'test', 'description' => 'snapshot']],
    ['kvm.snapshots.update', 'PATCH', "/v1/kvm/instances/{$id}/snapshots/{$recordId}", static fn () => $client->kvm()->snapshots()->update($id, $recordId, ['name' => 'renamed'], 'snapshot-update-1'), ['name' => 'renamed']],
    ['kvm.snapshots.delete', 'DELETE', "/v1/kvm/instances/{$id}/snapshots/{$recordId}", static fn () => $client->kvm()->snapshots()->delete($id, $recordId, 'snapshot-delete-1'), null],
    ['billing.orders.all', 'GET', '/v1/billing/orders', static fn () => $client->billing()->orders()->all(), null],
    ['billing.orders.pay', 'POST', '/v1/billing/orders/pay', static fn () => $client->billing()->orders()->pay('pay-token', 'order-pay-1'), ['token' => 'pay-token']],
    ['billing.recharges.all', 'GET', '/v1/billing/recharges', static fn () => $client->billing()->recharges()->all(), null],
    ['billing.recharges.create', 'POST', '/v1/billing/recharges', static fn () => $client->billing()->recharges()->create(10, 'notchpay', [$id]), ['amountUsd' => 10, 'gateway' => 'notchpay', 'retryOf' => [$id]]],
    ['billing.recharges.status', 'GET', '/v1/billing/recharges/INV-1', static fn () => $client->billing()->recharges()->status('INV-1'), null],
    ['billing.recharges.abandon', 'POST', '/v1/billing/recharges/abandon', static fn () => $client->billing()->recharges()->abandon([$id]), ['topupIds' => [$id]]],
];

foreach ($calls as [$name, $method, $path, $invoke, $expectedBody]) {
    $invoke();
    $request = $requests[array_key_last($requests)];
    if ($request['method'] !== $method || $request['path'] !== $path || !in_array("Authorization: Bearer kh_live_test", $request['headers'], true) || !in_array('User-Agent: kmerhosting-php/' . Client::VERSION, $request['headers'], true)) {
        throw new RuntimeException("Contract mismatch for {$name}");
    }
    if ($method === 'GET' && $request['idempotencyKey'] !== null) {
        throw new RuntimeException("Unexpected idempotency key for {$name}");
    }
    if ($method !== 'GET' && $request['idempotencyKey'] === null) {
        throw new RuntimeException("Missing idempotency key for {$name}");
    }
    if ($expectedBody !== null && $request['body'] !== $expectedBody) {
        throw new RuntimeException("Payload mismatch for {$name}");
    }
}

if (count($requests) !== 49) {
    throw new RuntimeException('Expected 49 SDK operations to be tested');
}
if (Client::VERSION !== '0.6.0') {
    throw new RuntimeException('Unexpected SDK version');
}

$errorClient = new Client('kh_live_test', 'https://example.test', 30, static fn (): array => [
    'status' => 403,
    'body' => ['error' => ['code' => 'insufficient_scope', 'message' => 'The scope is missing.', 'request_id' => 'request-1']],
]);
try {
    $errorClient->account()->get();
    throw new RuntimeException('Expected ApiException');
} catch (ApiException $error) {
    if ($error->status !== 403 || $error->apiCode !== 'insufficient_scope' || $error->requestId !== 'request-1' || $error->getMessage() !== 'The scope is missing.') {
        throw new RuntimeException('Structured API error was not preserved');
    }
}

$searches = [];
$searchClient = new Client('kh_live_test', 'https://example.test', 30, static function (string $method, string $path, ?array $body, array $headers) use (&$searches): array {
    $searches[] = compact('method', 'path', 'headers');
    return ['status' => 200, 'body' => ['results' => [['domainName' => 'example.com'], ['domainName' => 'example.cm']]]];
}, 'https://domain.example.test/');
$result = $searchClient->domains()->search(['example.com', ' example.cm ']);
if (count($result['results']) !== 2 || $searches[0]['method'] !== 'GET' || $searches[0]['path'] !== 'https://domain.example.test/api/domain-search?domains=example.com%2Cexample.cm') {
    throw new RuntimeException('Domain search contract mismatch');
}
foreach ($searches[0]['headers'] as $header) {
    if (str_starts_with($header, 'Authorization:')) {
        throw new RuntimeException('Domain search must not send the API key');
    }
}
foreach ([[], array_map(static fn (int $i): string => "d{$i}.com", range(1, 21))] as $invalid) {
    try {
        $searchClient->domains()->search($invalid);
        throw new RuntimeException('Expected InvalidArgumentException');
    } catch (InvalidArgumentException) {
    }
}

// Retries: 429 honors Retry-After, 502 uses bounded backoff, the idempotency key is reused.
$attempts = [];
$waits = [];
$script = [
    ['status' => 429, 'headers' => ['Retry-After' => '2', 'X-RateLimit-Limit' => '60', 'X-RateLimit-Remaining' => '0'], 'body' => ['error' => ['code' => 'rate_limit_exceeded', 'message' => 'slow down', 'request_id' => 'r1']]],
    ['status' => 502, 'body' => []],
    ['status' => 202, 'body' => ['data' => ['ok' => true], 'request_id' => 'r2']],
];
$retryClient = new Client('kh_live_test', 'https://example.test', 30, static function (string $method, string $path, ?array $body, array $headers, ?string $key) use (&$attempts, $script): array {
    $attempts[] = $key;
    return $script[min(count($attempts) - 1, count($script) - 1)];
}, 'https://domain.example.test', 3, static function (float $seconds) use (&$waits): void {
    $waits[] = $seconds;
});
$retryClient->kvm()->action($id, 'restart');
if (count($attempts) !== 3 || count(array_unique($attempts)) !== 1 || $attempts[0] === null) {
    throw new RuntimeException('Retries must reuse the same idempotency key');
}
if ($waits[0] < 2.0 || $waits[0] > 2.3 || $waits[1] > 1.0) {
    throw new RuntimeException('Unexpected retry delays');
}

$attempts = [];
$limitedClient = new Client('kh_live_test', 'https://example.test', 30, static function () use (&$attempts): array {
    $attempts[] = 1;
    return ['status' => 429, 'headers' => ['retry-after' => '7', 'x-ratelimit-limit' => '60', 'x-ratelimit-remaining' => '0'], 'body' => ['error' => ['code' => 'rate_limit_exceeded', 'message' => 'slow down']]];
}, 'https://domain.example.test', 3, static function (float $seconds): void {
});
try {
    $limitedClient->account()->get();
    throw new RuntimeException('Expected RateLimitException');
} catch (RateLimitException $error) {
    if (count($attempts) !== 3 || $error->retryAfter !== 7.0 || $error->limit !== 60 || $error->status !== 429 || !($error instanceof ApiException)) {
        throw new RuntimeException('RateLimitException contract mismatch');
    }
}

// A per-account operation quota is not retried; neither is a Retry-After past retryMaxDelay.
foreach ([
    ['code' => 'operation_quota_exceeded', 'retryAfter' => '3600', 'quota' => true],
    ['code' => 'rate_limit_exceeded', 'retryAfter' => '120', 'quota' => false],
] as $case) {
    $attempts = [];
    $quotaClient = new Client('kh_live_test', 'https://example.test', 30, static function () use (&$attempts, $case): array {
        $attempts[] = 1;
        return ['status' => 429, 'headers' => ['Retry-After' => $case['retryAfter']], 'body' => ['error' => ['code' => $case['code'], 'message' => 'later']]];
    }, 'https://domain.example.test', 3, static function (float $seconds): void {
        throw new RuntimeException('Must not wait before refusing');
    });
    try {
        $quotaClient->call('billing.orders.pay', [], [], ['token' => 't']);
        throw new RuntimeException('Expected RateLimitException');
    } catch (RateLimitException $error) {
        if (count($attempts) !== 1 || $error->apiCode !== $case['code'] || $error->quotaExceeded() !== $case['quota'] || $error->retryAfter !== (float) $case['retryAfter']) {
            throw new RuntimeException("Quota handling mismatch for {$case['code']}");
        }
    }
}

// Free plans stay in the Dashboard: a structured 403.
$freeClient = new Client('kh_live_test', 'https://example.test', 30, static fn (): array => [
    'status' => 403,
    'body' => ['error' => ['code' => 'free_plan_dashboard_only', 'message' => 'Free plans are managed in the Dashboard.']],
]);
try {
    $freeClient->lxc()->setAutoRenew($id, true);
    throw new RuntimeException('Expected ApiException');
} catch (RateLimitException) {
    throw new RuntimeException('A 403 is not a rate limit');
} catch (ApiException $error) {
    if ($error->status !== 403 || $error->apiCode !== ApiException::FREE_PLAN_DASHBOARD_ONLY) {
        throw new RuntimeException('free_plan_dashboard_only was not preserved');
    }
}

$attempts = [];
$noRetry = new Client('kh_live_test', 'https://example.test', 30, static function () use (&$attempts): array {
    $attempts[] = 1;
    return ['status' => 503, 'body' => []];
}, 'https://domain.example.test', 1);
try {
    $noRetry->account()->get();
} catch (ApiException) {
}
if (count($attempts) !== 1) {
    throw new RuntimeException('maxAttempts=1 must disable retries');
}

// Every operation by name.
$requests = [];
$client->call('lxc.instances.read', ['serviceId' => 'a b/c']);
if ($requests[0]['path'] !== '/v1/lxc/instances/a%20b%2Fc' || $requests[0]['idempotencyKey'] !== null) {
    throw new RuntimeException('call() path parameters mismatch');
}
$client->call('billing.orders.list', [], [], ['status' => 'pending']);
if ($requests[1]['path'] !== '/v1/billing/orders?status=pending' || $requests[1]['body'] !== null) {
    throw new RuntimeException('call() must send GET members in the query');
}
$client->call('billing.orders.pay', [], [], ['token' => 't']);
if ($requests[2]['idempotencyKey'] === null) {
    throw new RuntimeException('call() must add an idempotency key to a change');
}
foreach ([
    ['billing.orders.pay', [], 'the field token is required'],
    ['lxc.instances.read', [], 'the path parameter serviceId is missing'],
    ['no.such.operation', [], 'Unknown KmerHosting operation'],
] as [$operation, $params, $message]) {
    try {
        $client->call($operation, $params);
        throw new RuntimeException("Expected a refusal for {$operation}");
    } catch (InvalidArgumentException $error) {
        if (!str_contains($error->getMessage(), $message)) {
            throw new RuntimeException("Unexpected refusal for {$operation}: {$error->getMessage()}");
        }
    }
}
if (count($requests) !== 3) {
    throw new RuntimeException('Refused calls must send nothing');
}

$fileRequests = [];
$fileClient = new Client('kh_live_test', 'https://example.test', 30, static function (string $method, string $path, ?array $body, array $headers) use (&$fileRequests): array {
    $fileRequests[] = $headers;
    return ['status' => 200, 'headers' => ['Content-Type' => 'application/pdf'], 'body' => '%PDF-1.7'];
});
$fileClient->call('health');
$pdf = $fileClient->callRaw('billing.documents.pdf', ['documentId' => 'INV-1']);
if (in_array('Authorization: Bearer kh_live_test', $fileRequests[0], true) || !in_array('Authorization: Bearer kh_live_test', $fileRequests[1], true) || $pdf->body !== '%PDF-1.7' || $pdf->contentType() !== 'application/pdf') {
    throw new RuntimeException('Public operations or raw files mismatch');
}

// The operation table matches the OpenAPI copy.
$spec = json_decode((string) file_get_contents(__DIR__ . '/../openapi/openapi.json'), true, 512, JSON_THROW_ON_ERROR);
$inSpec = [];
foreach ($spec['paths'] as $path => $methods) {
    foreach ($methods as $method => $op) {
        if (in_array($method, ['get', 'post', 'put', 'patch', 'delete'], true)) {
            $inSpec[] = strtoupper($method) . " {$path} " . ($op['operationId'] ?? '');
        }
    }
}
$inTable = array_map(static fn ($op): string => "{$op->method} {$op->path} {$op->id}", Operations::all());
sort($inSpec);
sort($inTable);
if ($inSpec !== $inTable) {
    throw new RuntimeException('The operation table does not match openapi/openapi.json');
}
if (count($inTable) !== 231) {
    throw new RuntimeException('Expected 231 operations, got ' . count($inTable));
}
foreach (['referral.attach', 'support.tickets.rate', 'billing.refunds.create', 'partner.activate', 'affiliate.payouts.request'] as $removed) {
    if (Operations::find($removed) !== null) {
        throw new RuntimeException("{$removed} is no longer an API operation");
    }
}
if (in_array('free', array_column(Operations::find('lxc.domains.create')->fields, 'name'), true) || Operations::find('lxc.usage')?->path !== '/v1/lxc/usage') {
    throw new RuntimeException('LXC operations mismatch');
}
if (!Operations::find('billing.orders.pay')->spendsCredit() || Operations::find('billing.recharges.create')->spendsCredit() || !in_array('billing.orders.list', array_map(static fn ($op) => $op->name, Operations::byTag('billing')), true)) {
    throw new RuntimeException('Operation lookups mismatch');
}

echo "PHP SDK contract tests passed (49 typed methods, call(), " . count($inTable) . " operations, domain search)\n";

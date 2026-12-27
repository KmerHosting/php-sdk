<?php

declare(strict_types=1);

namespace KmerHosting;

/**
 * HTTP 429. `retryAfter` is the server-suggested wait in seconds, when it was sent. The `apiCode`
 * `operation_quota_exceeded` means the account used its quota for that operation; it is not
 * retried, and `retryAfter` says when the quota resets.
 */
final class RateLimitException extends ApiException
{
    public const OPERATION_QUOTA_EXCEEDED = 'operation_quota_exceeded';

    public function __construct(
        string $message,
        string $apiCode,
        ?string $requestId = null,
        mixed $body = null,
        public readonly ?float $retryAfter = null,
        public readonly ?int $limit = null,
        public readonly ?int $remaining = null,
    ) {
        parent::__construct($message, 429, $apiCode, $requestId, $body);
    }

    /** True when the account used its quota for this operation, rather than the request rate. */
    public function quotaExceeded(): bool
    {
        return $this->apiCode === self::OPERATION_QUOTA_EXCEEDED;
    }
}

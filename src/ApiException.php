<?php

declare(strict_types=1);

namespace KmerHosting;

use RuntimeException;

class ApiException extends RuntimeException
{
    /** HTTP 403: free plans are ordered and changed in the Dashboard only; their services are read-only here. */
    public const FREE_PLAN_DASHBOARD_ONLY = 'free_plan_dashboard_only';

    public function __construct(
        string $message,
        public readonly int $status,
        public readonly string $apiCode,
        public readonly ?string $requestId = null,
        public readonly mixed $body = null,
    ) {
        parent::__construct($message, $status);
    }
}

<?php

declare(strict_types=1);

namespace KmerHosting;

/** One operation of the KmerHosting API. `scope` is null for public operations. */
final class Operation
{
    /**
     * @param list<string> $params
     * @param list<array{name: string, type: string, required: bool}> $query
     * @param list<array{name: string, type: string, required: bool}> $fields
     */
    public function __construct(
        public readonly string $name,
        public readonly string $id,
        public readonly string $method,
        public readonly string $path,
        public readonly string $tag,
        public readonly string $summary,
        public readonly ?string $scope,
        public readonly bool $write,
        public readonly bool $public,
        public readonly array $params,
        public readonly array $query,
        public readonly array $fields,
    ) {
    }

    /** Paid from the account credit: needs the `orders:write` scope. */
    public function spendsCredit(): bool
    {
        return $this->scope === 'orders:write';
    }
}

<?php

declare(strict_types=1);

namespace KmerHosting;

/** An answer as it came, for files such as invoice PDFs. */
final class RawResponse
{
    /** @param array<string, string> $headers Lower-case header names. */
    public function __construct(
        public readonly int $status,
        public readonly string $body,
        public readonly array $headers = [],
    ) {
    }

    public function contentType(): ?string
    {
        return $this->headers['content-type'] ?? null;
    }
}

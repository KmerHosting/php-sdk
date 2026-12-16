<?php

declare(strict_types=1);

namespace KmerHosting;

use InvalidArgumentException;

/** The operation table, generated from the API's OpenAPI document by scripts/sync-operations.py. */
final class Operations
{
    /** @var list<Operation>|null */
    private static ?array $all = null;

    /** @return list<Operation> Every operation, in the order of the OpenAPI document. */
    public static function all(): array
    {
        if (self::$all === null) {
            $raw = file_get_contents(__DIR__ . '/operations.json');
            if ($raw === false) {
                throw new InvalidArgumentException('operations.json is missing.');
            }
            self::$all = array_map(
                static fn (array $op): Operation => new Operation(
                    $op['name'],
                    $op['id'],
                    $op['method'],
                    $op['path'],
                    $op['tag'],
                    $op['summary'],
                    $op['scope'],
                    $op['write'],
                    $op['public'],
                    $op['params'],
                    $op['query'],
                    $op['fields'],
                ),
                json_decode($raw, true, 512, JSON_THROW_ON_ERROR),
            );
        }
        return self::$all;
    }

    /** The operation with this name or `operationId`. */
    public static function find(string $name): ?Operation
    {
        foreach (self::all() as $op) {
            if ($op->name === $name || $op->id === $name) {
                return $op;
            }
        }
        return null;
    }

    /** @return list<Operation> The operations of one tag (`Billing`, `LXC`...), compared without case. */
    public static function byTag(string $tag): array
    {
        $wanted = strtolower($tag);
        return array_values(array_filter(self::all(), static fn (Operation $op): bool => strtolower($op->tag) === $wanted));
    }
}

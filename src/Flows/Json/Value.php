<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json;

use JsonSerializable;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * Checks and renders Flow JSON property values.
 *
 * @internal
 */
final class Value
{
    /**
     * Static text must be filled and within the limit; expressions are checked by Meta.
     */
    public static function text(string|Expression $value, int $limit, string $field): string|Expression
    {
        return $value instanceof Expression ? $value : Guard::text($value, $limit, $field);
    }

    /**
     * Static text must be filled; Meta documents no limit for it.
     */
    public static function filled(string|Expression $value, string $field): string|Expression
    {
        return $value instanceof Expression ? $value : Guard::filled($value, $field);
    }

    /**
     * The value as plain Flow JSON data: builders and expressions become arrays and strings.
     */
    public static function render(mixed $value): mixed
    {
        return match (true) {
            $value instanceof JsonSerializable => self::render($value->jsonSerialize()),
            is_array($value) => self::renderAll($value),
            default => $value,
        };
    }

    /**
     * Each value rendered, keys kept.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, mixed>  $values
     * @return array<TKey, mixed>
     */
    public static function renderAll(array $values): array
    {
        return array_map(self::render(...), $values);
    }
}

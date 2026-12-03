<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;

/**
 * Declares screen data from an example value, as Meta requires each field's type and
 * `__example__`: `'Ana'` declares a string, `[['id' => '1', 'title' => 'Swedish']]` an array
 * of objects with string `id` and `title`.
 *
 * @internal
 */
final class DataSchema
{
    /**
     * @return array<string, mixed>
     */
    public static function fromExample(string $field, mixed $example): array
    {
        return [...self::type($field, $example), '__example__' => $example];
    }

    /**
     * @return array<string, mixed>
     */
    private static function type(string $field, mixed $example): array
    {
        return match (true) {
            is_string($example) => ['type' => 'string'],
            is_int($example), is_float($example) => ['type' => 'number'],
            is_bool($example) => ['type' => 'boolean'],
            is_array($example) && array_is_list($example) => ['type' => 'array', 'items' => self::type($field, $example[0] ?? throw InvalidRequest::invalid("data [{$field}]", 'needs an example item to tell its type'))],
            is_array($example) => ['type' => 'object', 'properties' => array_map(static fn (mixed $value): array => self::type($field, $value), $example)],
            default => throw InvalidRequest::invalid("data [{$field}]", 'examples must be strings, numbers, booleans, arrays or objects; Flows have no null'),
        };
    }
}

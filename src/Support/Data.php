<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Support;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Reads values out of decoded JSON without trusting their types. Anything missing or of an
 * unexpected type reads as null or empty, so one odd field never breaks a whole payload.
 *
 * @internal
 */
final class Data
{
    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function string(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * Integers, and the numeric strings Meta often sends them as.
     *
     * @param  array<array-key, mixed>  $data
     */
    public static function int(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;

        return match (true) {
            is_int($value) => $value,
            is_string($value) && preg_match('/^-?\d+$/', $value) === 1 => (int) $value,
            default => null,
        };
    }

    /**
     * An ID, which Meta sends as a string in most payloads and as a number in some.
     *
     * @param  array<array-key, mixed>  $data
     */
    public static function id(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return match (true) {
            is_string($value) && $value !== '' => $value,
            is_int($value) => (string) $value,
            default => null,
        };
    }

    /**
     * A date sent as a Unix timestamp in seconds, read as UTC, or as Graph's ISO 8601 form
     * `2023-05-21T11:18:09+0000`.
     *
     * @param  array<array-key, mixed>  $data
     */
    public static function time(array $data, string $key): ?DateTimeImmutable
    {
        $timestamp = self::int($data, $key);

        if ($timestamp !== null) {
            return (new DateTimeImmutable('@'.$timestamp))->setTimezone(new DateTimeZone('UTC'));
        }

        $value = self::string($data, $key);

        if ($value === null) {
            return null;
        }

        $time = DateTimeImmutable::createFromFormat('Y-m-d\TH:i:sO', $value);

        return $time === false ? null : $time;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function float(array $data, string $key): ?float
    {
        $value = $data[$key] ?? null;

        return is_int($value) || is_float($value) || (is_string($value) && is_numeric($value)) ? (float) $value : null;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function bool(array $data, string $key): bool
    {
        return ($data[$key] ?? null) === true;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<string, mixed>
     */
    public static function object(array $data, string $key): array
    {
        $value = $data[$key] ?? null;

        if (! is_array($value) || ($value !== [] && array_is_list($value))) {
            return [];
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * The strings in a list, skipping anything that isn't one.
     *
     * @param  array<array-key, mixed>  $data
     * @return list<string>
     */
    public static function strings(array $data, string $key): array
    {
        $value = $data[$key] ?? null;

        return is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }

    /**
     * The objects in a list, skipping anything that isn't one.
     *
     * @param  array<array-key, mixed>  $data
     * @return list<array<string, mixed>>
     */
    public static function objects(array $data, string $key): array
    {
        $value = $data[$key] ?? null;

        if (! is_array($value)) {
            return [];
        }

        $objects = [];

        foreach ($value as $item) {
            if (is_array($item) && ! array_is_list($item)) {
                /** @var array<string, mixed> $item */
                $objects[] = $item;
            }
        }

        return $objects;
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Support;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;

/**
 * @internal
 */
final class Assert
{
    /**
     * Checks a required field isn't blank and returns it.
     */
    public static function filled(string $value, string $field): string
    {
        if (trim($value) === '') {
            throw InvalidMessage::invalid($field, 'is empty');
        }

        return $value;
    }

    /**
     * Checks a required text field against Meta's character limit and returns it.
     */
    public static function text(string $value, int $limit, string $field): string
    {
        if (mb_strlen(self::filled($value, $field)) > $limit) {
            throw InvalidMessage::tooLong($field, $limit);
        }

        return $value;
    }

    /**
     * @param  array<array-key, mixed>  $items
     */
    public static function count(array $items, int $min, int $max, string $what): void
    {
        if (count($items) < $min || count($items) > $max) {
            throw InvalidMessage::count($what, $min, $max);
        }
    }

    /**
     * @param  list<string>  $values
     */
    public static function unique(array $values, string $field): void
    {
        $seen = [];

        foreach ($values as $value) {
            if (isset($seen[$value])) {
                throw InvalidMessage::duplicate($field, $value);
            }

            $seen[$value] = true;
        }
    }

    public static function range(int $value, int $min, int $max, string $field): int
    {
        if ($value < $min || $value > $max) {
            throw InvalidMessage::outOfRange($field, $value, $min, $max);
        }

        return $value;
    }

    public static function url(string $url, string $field): string
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);

        if (filter_var($url, FILTER_VALIDATE_URL) === false || ! in_array($scheme, ['http', 'https'], true)) {
            throw InvalidMessage::invalid($field, "[{$url}] is not an http or https URL");
        }

        return $url;
    }
}

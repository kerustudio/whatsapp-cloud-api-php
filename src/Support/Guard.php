<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Support;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;

/**
 * Checks request values against Meta's documented limits before anything is sent.
 *
 * @internal
 */
final class Guard
{
    /**
     * Checks a value isn't blank and returns it.
     */
    public static function filled(string $value, string $field): string
    {
        if (trim($value) === '') {
            throw InvalidRequest::empty($field);
        }

        return $value;
    }

    /**
     * Checks text isn't blank or over the limit and returns it.
     */
    public static function text(string $value, int $limit, string $field): string
    {
        if (mb_strlen(self::filled($value, $field)) > $limit) {
            throw InvalidRequest::tooLong($field, $limit);
        }

        return $value;
    }

    public static function optionalText(?string $value, int $limit, string $field): ?string
    {
        if ($value !== null && mb_strlen($value) > $limit) {
            throw InvalidRequest::tooLong($field, $limit);
        }

        return $value;
    }

    /**
     * @template T of array<array-key, mixed>
     *
     * @param  T  $items
     * @return T
     */
    public static function count(array $items, int $min, int $max, string $what): array
    {
        if (count($items) < $min || count($items) > $max) {
            throw InvalidRequest::count($what, $min, $max);
        }

        return $items;
    }

    public static function range(?int $value, int $min, int $max, string $field): ?int
    {
        if ($value !== null && ($value < $min || $value > $max)) {
            throw InvalidRequest::outOfRange($field, $value, $min, $max);
        }

        return $value;
    }

    /**
     * Checks for an absolute http or https URL, or https only, and returns it.
     */
    public static function url(string $url, string $field, bool $httpsOnly = false): string
    {
        $schemes = $httpsOnly ? ['https'] : ['http', 'https'];

        if (filter_var($url, FILTER_VALIDATE_URL) === false || ! in_array(parse_url($url, PHP_URL_SCHEME), $schemes, true)) {
            throw InvalidRequest::invalid($field, "[{$url}] is not an ".implode(' or ', $schemes).' URL');
        }

        return $url;
    }

    /**
     * Checks for an email address within the limit, and returns it.
     */
    public static function email(string $email, int $limit, string $field): string
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw InvalidRequest::invalid($field, "[{$email}] is not an email address");
        }

        return self::text($email, $limit, $field);
    }

    /**
     * Checks for a string of digits only, and returns it.
     */
    public static function digits(string $value, int $min, int $max, string $field): string
    {
        if (preg_match('/^\d{'.$min.','.$max.'}$/', $value) !== 1) {
            throw InvalidRequest::invalid($field, $min === $max ? "must be {$min} digits" : "must be {$min} to {$max} digits");
        }

        return $value;
    }

    /**
     * Checks for the 6 digits of a verification code or two-step verification PIN, and
     * returns them.
     */
    public static function sixDigits(string $value, string $field): string
    {
        return self::digits($value, 6, 6, $field);
    }

    /**
     * Checks for an ISO 3166-1 alpha-2 country code, such as `IN`, and returns it.
     */
    public static function countryCode(string $code, string $field): string
    {
        if (preg_match('/^[A-Z]{2}$/', $code) !== 1) {
            throw InvalidRequest::invalid($field, "[{$code}] is not an ISO 3166-1 alpha-2 country code, such as IN");
        }

        return $code;
    }

    public static function positive(?int $value, string $field): ?int
    {
        if ($value !== null && $value < 1) {
            throw InvalidRequest::invalid($field, "must be at least 1, not {$value}");
        }

        return $value;
    }
}

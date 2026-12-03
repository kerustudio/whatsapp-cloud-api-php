<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use InvalidArgumentException;

/**
 * A request, other than a message, that Meta would refuse: caught before it is sent.
 */
final class InvalidRequest extends InvalidArgumentException implements WhatsAppException
{
    public static function empty(string $field): self
    {
        return new self("The {$field} is empty.");
    }

    public static function tooLong(string $field, int $limit): self
    {
        return new self("The {$field} can be at most {$limit} characters.");
    }

    public static function count(string $items, int $min, int $max): self
    {
        return new self("There must be between {$min} and {$max} {$items}.");
    }

    public static function outOfRange(string $field, int $value, int $min, int $max): self
    {
        return new self("The {$field} must be between {$min} and {$max}, not {$value}.");
    }

    public static function invalid(string $field, string $reason): self
    {
        return new self("The {$field} {$reason}.");
    }
}

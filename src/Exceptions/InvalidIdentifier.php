<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use InvalidArgumentException;

final class InvalidIdentifier extends InvalidArgumentException implements WhatsAppException
{
    public static function bsuid(string $value): self
    {
        return new self("[{$value}] is not a business-scoped user ID. They look like US.13491208655302741918.");
    }

    public static function phone(string $value): self
    {
        return new self("[{$value}] is neither a phone number with its country code nor a business-scoped user ID.");
    }

    public static function group(string $value): self
    {
        return new self("[{$value}] is not a group ID.");
    }

    public static function userWithoutIdentifier(): self
    {
        return new self('A WhatsApp user needs a phone number, a business-scoped user ID or a parent business-scoped user ID.');
    }

    public static function parentBsuidNotSupported(string $value, string $feature): self
    {
        return new self("{$feature} doesn't accept parent business-scoped user IDs such as [{$value}]. Use the user's own BSUID.");
    }
}

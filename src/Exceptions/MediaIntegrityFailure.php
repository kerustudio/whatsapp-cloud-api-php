<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use RuntimeException;

/**
 * The downloaded file doesn't match the SHA-256 hash Meta reported for it.
 */
final class MediaIntegrityFailure extends RuntimeException implements WhatsAppException
{
    public static function hashMismatch(string $expected, string $actual): self
    {
        return new self("The downloaded media's SHA-256 hash [{$actual}] doesn't match the expected [{$expected}].");
    }
}

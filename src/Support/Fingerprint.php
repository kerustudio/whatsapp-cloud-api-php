<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Support;

/**
 * A short, stable hash of a value, for telling apart updates that carry no ID of their own.
 *
 * @internal
 */
final class Fingerprint
{
    public static function of(mixed $value): string
    {
        return hash('xxh128', serialize($value));
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use InvalidArgumentException;

/**
 * Media downloads carry the access token, so they only go to Meta's own media hosts.
 */
final class UntrustedMediaUrl extends InvalidArgumentException implements WhatsAppException
{
    public static function for(string $url): self
    {
        return new self("[{$url}] is not a Meta media URL, so the access token won't be sent to it.");
    }
}

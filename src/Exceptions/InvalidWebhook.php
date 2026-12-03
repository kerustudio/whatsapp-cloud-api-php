<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use InvalidArgumentException;
use Throwable;

/**
 * A webhook request that didn't come from Meta, or that can't be read.
 */
final class InvalidWebhook extends InvalidArgumentException implements WhatsAppException
{
    public static function signatureMissing(): self
    {
        return new self('The webhook has no X-Hub-Signature-256 header.');
    }

    public static function signatureMismatch(): self
    {
        return new self('The webhook signature does not match the payload. Check the app secret.');
    }

    public static function unreadable(?Throwable $previous = null): self
    {
        return new self('The webhook payload is not a JSON object.', 0, $previous);
    }

    public static function verificationFailed(): self
    {
        return new self('The webhook verification request has the wrong mode or verify token.');
    }
}

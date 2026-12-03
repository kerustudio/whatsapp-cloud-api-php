<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use InvalidArgumentException;

final class InvalidConfiguration extends InvalidArgumentException implements WhatsAppException
{
    public static function missing(string $what): self
    {
        return new self("A WhatsApp client needs a {$what}.");
    }

    public static function businessAccountRequired(string $feature): self
    {
        return new self("{$feature} belong to a WhatsApp Business Account. Set its ID with Factory::withBusinessAccountId().");
    }

    public static function appIdRequired(): self
    {
        return new self('Resumable uploads are made through your Meta app. Set its ID with Factory::withAppId().');
    }

    public static function apiVersion(string $version): self
    {
        return new self("[{$version}] is not a Graph API version. Use the form v27.0.");
    }

    public static function missingHttpClient(): self
    {
        return new self('No HTTP client was given. Pass a PSR-18 client with its PSR-17 factories, or install guzzlehttp/guzzle.');
    }
}

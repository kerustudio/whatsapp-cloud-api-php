<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Payments;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Where the merchant links a payment configuration to their gateway account, until it
 * expires.
 */
final readonly class OAuthLink
{
    public function __construct(
        public ?string $url,
        public ?DateTimeImmutable $expiresAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(Data::string($data, 'oauth_url'), Data::time($data, 'expiration'));
    }
}

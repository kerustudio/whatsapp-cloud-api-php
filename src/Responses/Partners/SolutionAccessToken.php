<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Partners;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use SensitiveParameter;

/**
 * A token for a customer's business, given to a partner in a multi-partner solution the
 * customer shared their business account with.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-solution/access-token-api
 */
final readonly class SolutionAccessToken
{
    public function __construct(
        #[SensitiveParameter] public string $accessToken,
        public ?DateTimeImmutable $expiresAt = null,
    ) {}

    /**
     * Reads the token flat, as the reference shows it, or in a `data` list, as the migration
     * guide shows it.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $token = Data::objects($data, 'data')[0] ?? $data;
        $accessToken = Data::string($token, 'access_token');

        return $accessToken === null ? null : new self($accessToken, Data::time($token, 'expires_at'));
    }
}

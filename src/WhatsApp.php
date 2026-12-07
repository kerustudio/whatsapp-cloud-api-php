<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi;

use SensitiveParameter;

final class WhatsApp
{
    public const DEFAULT_API_VERSION = 'v27.0';

    public const DEFAULT_BASE_URI = 'https://graph.facebook.com';

    /**
     * A client for one business phone number, using Guzzle when it is installed.
     */
    public static function client(string $accessToken, string $phoneNumberId, ?string $businessAccountId = null): Client
    {
        $factory = self::factory()
            ->withAccessToken($accessToken)
            ->withPhoneNumberId($phoneNumberId);

        return ($businessAccountId === null ? $factory : $factory->withBusinessAccountId($businessAccountId))->make();
    }

    /**
     * A client for a Tech Provider's or Solution Partner's app and business portfolio, using
     * Guzzle when it is installed.
     */
    public static function partner(
        string $accessToken,
        string $appId,
        string $businessId,
        #[SensitiveParameter] ?string $appSecret = null,
    ): PartnerClient {
        $factory = self::factory()
            ->withAccessToken($accessToken)
            ->withAppId($appId)
            ->withBusinessId($businessId);

        return ($appSecret === null ? $factory : $factory->withAppSecret($appSecret))->makePartner();
    }

    public static function factory(): Factory
    {
        return new Factory;
    }
}

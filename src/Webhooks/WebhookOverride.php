<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * An alternate callback URL for a phone number's or business account's webhooks, with the
 * verify token Meta sends to it. The URL is at most 200 characters, and its server needs a
 * valid TLS certificate. Template and account webhooks always go to the app's callback URL.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/override
 */
final readonly class WebhookOverride
{
    public const MAX_URL_LENGTH = 200;

    public function __construct(
        public string $callbackUrl,
        public string $verifyToken,
    ) {
        Guard::text(Guard::url($callbackUrl, 'webhook callback URL', httpsOnly: true), self::MAX_URL_LENGTH, 'webhook callback URL');
        Guard::filled($verifyToken, 'webhook verify token');
    }

    /**
     * @return array{override_callback_uri: string, verify_token: string}
     */
    public function toArray(): array
    {
        return ['override_callback_uri' => $this->callbackUrl, 'verify_token' => $this->verifyToken];
    }
}

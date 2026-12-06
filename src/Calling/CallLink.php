<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;

/**
 * A `wa.me/call` link that calls a business number. Desktop apps don't support it.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/call-button-messages-deep-links
 */
final class CallLink
{
    /**
     * A link to the number, whose payload is returned as `deeplink_payload` in call webhooks.
     */
    public static function to(string $businessPhoneNumber, ?string $payload = null): string
    {
        $digits = preg_replace('/\D+/', '', $businessPhoneNumber) ?? '';

        if ($digits === '') {
            throw InvalidRequest::invalid('call link number', "must be a phone number, not {$businessPhoneNumber}");
        }

        return 'https://wa.me/call/'.$digits.($payload === null ? '' : '?'.http_build_query(['biz_payload' => $payload]));
    }
}

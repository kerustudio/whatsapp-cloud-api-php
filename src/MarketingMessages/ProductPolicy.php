<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\MarketingMessages;

/**
 * What happens to a marketing message when the business hasn't met the Marketing Messages API
 * onboarding requirements. Meta falls back to Cloud API by default.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/send-marketing-messages#send-marketing-template-messages
 */
enum ProductPolicy: string
{
    case CloudApiFallback = 'CLOUD_API_FALLBACK';
    case Strict = 'STRICT';
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\PhoneNumbers;

/**
 * Whether a phone number has been verified with a code. A pre-verified number's
 * verification expires after 90 days.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/pre-verified-numbers
 */
enum CodeVerificationStatus: string
{
    case Verified = 'VERIFIED';
    case NotVerified = 'NOT_VERIFIED';
    case Expired = 'EXPIRED';
}

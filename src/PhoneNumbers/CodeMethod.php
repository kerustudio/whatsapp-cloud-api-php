<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\PhoneNumbers;

/**
 * How Meta sends a phone number's verification code.
 */
enum CodeMethod: string
{
    case Sms = 'SMS';
    case Voice = 'VOICE';
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\PhoneNumbers;

/**
 * How recipients have received a number's messages in recent days.
 */
enum QualityRating: string
{
    case Green = 'GREEN';
    case Yellow = 'YELLOW';
    case Red = 'RED';
    case Unknown = 'UNKNOWN';
}

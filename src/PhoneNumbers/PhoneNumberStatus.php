<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\PhoneNumbers;

/**
 * A business phone number's status. Only connected numbers send and receive messages.
 */
enum PhoneNumberStatus: string
{
    case Banned = 'BANNED';
    case Connected = 'CONNECTED';
    case Deleted = 'DELETED';
    case Disconnected = 'DISCONNECTED';
    case Flagged = 'FLAGGED';
    case Migrated = 'MIGRATED';
    case Pending = 'PENDING';
    case RateLimited = 'RATE_LIMITED';
    case Restricted = 'RESTRICTED';
}

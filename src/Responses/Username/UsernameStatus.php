<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Username;

enum UsernameStatus: string
{
    /**
     * Approved and visible to WhatsApp users once usernames launch in their country.
     */
    case Approved = 'approved';

    /**
     * Held for the business phone number but not yet visible to WhatsApp users.
     */
    case Reserved = 'reserved';

    /**
     * Removed, by the business or by Meta. Only reported by webhook.
     */
    case Deleted = 'deleted';
}

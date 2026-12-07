<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Username;

/**
 * The state of a business username. An approved username is visible to WhatsApp users once
 * usernames launch in their country. A reserved one is held for the business phone number but
 * not yet visible. A deleted one was removed by the business or by Meta, which only webhooks
 * report.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-scoped-user-ids#business-usernames
 */
enum UsernameStatus: string
{
    case Approved = 'approved';
    case Reserved = 'reserved';
    case Deleted = 'deleted';
}

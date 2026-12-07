<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\BusinessAccounts;

/**
 * Meta's review status of a WhatsApp Business Account.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-account/whatsapp-business-account-api
 */
enum ReviewStatus: string
{
    case Approved = 'APPROVED';
    case Deferred = 'DEFERRED';
    case Pending = 'PENDING';
    case Rejected = 'REJECTED';
}

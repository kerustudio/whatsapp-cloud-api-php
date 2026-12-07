<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Partners;

/**
 * An app's part in a multi-partner solution: the owner that created it, or the partner
 * invited to it.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/application/application-solutions-api
 */
enum SolutionRole: string
{
    case Owner = 'OWNER';
    case Partner = 'PARTNER';
}

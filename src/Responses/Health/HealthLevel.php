<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Health;

/**
 * Whether an entity can send messages. A limited entity is usable, with the limits explained
 * in its additional info. A blocked one isn't usable until its errors are fixed.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/support/health-status
 */
enum HealthLevel: string
{
    case Available = 'AVAILABLE';
    case Limited = 'LIMITED';
    case Blocked = 'BLOCKED';
}

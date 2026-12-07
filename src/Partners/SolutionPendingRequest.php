<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Partners;

/**
 * A request on a multi-partner solution that awaits the other party's answer.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/multi-partner-solutions
 */
enum SolutionPendingRequest: string
{
    case None = 'NONE';
    case PendingActivation = 'PENDING_ACTIVATION';
    case PendingDeactivation = 'PENDING_DEACTIVATION';
}

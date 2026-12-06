<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Partners;

/**
 * A multi-partner solution's status: drafted, sent to the partner, accepted, rejected, awaiting
 * the partner's answer to a deactivation, or deactivated.
 */
enum SolutionStatus: string
{
    case Draft = 'DRAFT';
    case Initiated = 'INITIATED';
    case Active = 'ACTIVE';
    case Rejected = 'REJECTED';
    case PendingDeactivation = 'PENDING_DEACTIVATION';
    case Deactivated = 'DEACTIVATED';
}

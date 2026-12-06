<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

/**
 * How a call you placed is going, from its status webhooks.
 */
enum CallStatus: string
{
    case Ringing = 'RINGING';
    case Accepted = 'ACCEPTED';
    case Rejected = 'REJECTED';
}

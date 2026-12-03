<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Health;

enum HealthLevel: string
{
    case Available = 'AVAILABLE';

    /**
     * Usable, with limits explained in the entity's additional info.
     */
    case Limited = 'LIMITED';

    /**
     * Not usable until the entity's errors are fixed.
     */
    case Blocked = 'BLOCKED';
}

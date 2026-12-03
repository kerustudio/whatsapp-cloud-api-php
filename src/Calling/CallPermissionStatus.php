<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

enum CallPermissionStatus: string
{
    case NoPermission = 'no_permission';

    /** Granted for 7 days. */
    case Temporary = 'temporary';

    /**
     * Granted until revoked. Numbers on quality-based calling also report it when nothing is
     * stored, meaning they may call by default.
     */
    case Permanent = 'permanent';
}

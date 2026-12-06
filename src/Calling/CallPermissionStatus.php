<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

/**
 * A user's permission to be called. Temporary permission lasts 7 days, and permanent
 * permission until revoked. Numbers on quality-based calling also report permanent when
 * nothing is stored, meaning they may call by default.
 */
enum CallPermissionStatus: string
{
    case NoPermission = 'no_permission';
    case Temporary = 'temporary';
    case Permanent = 'permanent';
}

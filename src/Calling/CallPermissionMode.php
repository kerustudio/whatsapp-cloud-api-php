<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

/**
 * Whether calls need the user's approved permission, or only that they haven't revoked it.
 * Only numbers eligible for quality-based calling can use the latter.
 */
enum CallPermissionMode: string
{
    case ApprovedPermissionOnly = 'ALLOW_APPROVED_PERMISSION_ONLY';
    case UnlessPermissionRevoked = 'ALLOW_UNLESS_PERMISSION_REVOKED';
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates;

enum TemplateStatus: string
{
    case Approved = 'APPROVED';
    case Archived = 'ARCHIVED';
    case Deleted = 'DELETED';
    case Disabled = 'DISABLED';
    case InAppeal = 'IN_APPEAL';
    case LimitExceeded = 'LIMIT_EXCEEDED';
    case Paused = 'PAUSED';
    case Pending = 'PENDING';
    case PendingDeletion = 'PENDING_DELETION';
    case Rejected = 'REJECTED';

    /**
     * Whether Meta lets you edit a template in this status.
     */
    public function isEditable(): bool
    {
        return in_array($this, [self::Approved, self::Rejected, self::Paused], true);
    }
}

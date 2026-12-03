<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Groups;

/**
 * WhatsApp suspended the group, or lifted its suspension.
 */
final class GroupSuspensionChanged extends GroupEvent
{
    public const SUSPENDED = 'group_suspend';

    public const CLEARED = 'group_suspend_cleared';

    public function isSuspended(): bool
    {
        return $this->type === self::SUSPENDED;
    }
}

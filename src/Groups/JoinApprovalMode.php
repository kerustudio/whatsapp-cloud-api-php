<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Groups;

/**
 * Whether people who open a group's invite link join at once or ask to join first.
 */
enum JoinApprovalMode: string
{
    case AutoApprove = 'auto_approve';
    case ApprovalRequired = 'approval_required';
}

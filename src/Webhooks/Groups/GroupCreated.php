<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Groups;

use KeruStudio\WhatsAppCloudApi\Groups\JoinApprovalMode;

/**
 * The answer to creating a group: its ID and invite link, or the errors if it failed.
 */
final class GroupCreated extends GroupEvent
{
    public function __construct(
        GroupEnvelope $envelope,
        public readonly ?string $subject,
        public readonly ?string $description,
        public readonly ?string $inviteLink,
        public readonly ?JoinApprovalMode $joinApprovalMode,
    ) {
        parent::__construct($envelope);
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Groups;

use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Resources\Groups;

/**
 * Someone asked to join a group that requires approval, or withdrew their request.
 * Approve or reject open requests through {@see Groups}.
 */
final class JoinRequestUpdated extends GroupEvent
{
    public const CREATED = 'group_join_request_created';

    public const REVOKED = 'group_join_request_revoked';

    public function __construct(
        GroupEnvelope $envelope,
        public readonly ?string $joinRequestId,
        public readonly ?User $user,
        public readonly ?string $reason,
    ) {
        parent::__construct($envelope);
    }

    public function isWithdrawn(): bool
    {
        return $this->type === self::REVOKED;
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Groups;

use KeruStudio\WhatsAppCloudApi\Identity\User;

/**
 * People joined through the invite link, or their join requests were approved. From now
 * on you can message the group.
 */
final class ParticipantsJoined extends GroupEvent
{
    /**
     * @param  list<User>  $participants
     */
    public function __construct(
        GroupEnvelope $envelope,
        public readonly ?string $reason,
        public readonly array $participants,
    ) {
        parent::__construct($envelope);
    }
}

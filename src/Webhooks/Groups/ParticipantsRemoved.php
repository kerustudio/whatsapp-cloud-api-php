<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Groups;

use KeruStudio\WhatsAppCloudApi\Identity\User;

/**
 * Participants left the group, or you removed them. A removal can partly fail: those
 * Meta couldn't remove are in {@see $failed}.
 */
final class ParticipantsRemoved extends GroupEvent
{
    public const INITIATED_BY_BUSINESS = 'business';

    public const INITIATED_BY_PARTICIPANT = 'participant';

    /**
     * @param  list<User>  $removed
     * @param  list<FailedParticipant>  $failed
     */
    public function __construct(
        GroupEnvelope $envelope,
        public readonly ?string $initiatedBy,
        public readonly array $removed,
        public readonly array $failed,
    ) {
        parent::__construct($envelope);
    }

    /**
     * Whether the participant left on their own rather than being removed by you.
     */
    public function participantLeft(): bool
    {
        return $this->initiatedBy === self::INITIATED_BY_PARTICIPANT;
    }
}

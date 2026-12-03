<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;

/**
 * The fields every incoming message shares.
 *
 * @internal
 */
final readonly class Envelope
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $id,
        public ?DateTimeImmutable $sentAt,
        public ?User $from,
        public ?Group $group,
        public ?Context $context,
        public ?Referral $referral,
        public array $raw,
    ) {}
}

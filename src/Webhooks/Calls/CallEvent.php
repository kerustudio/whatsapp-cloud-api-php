<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Calls;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Calling\CallDirection;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * An event on a call, with the WhatsApp user on it whichever side called.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/reference
 */
abstract class CallEvent implements Update
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly ?User $user,
        public readonly ?CallDirection $direction,
        public readonly ?DateTimeImmutable $at,
        public readonly array $raw,
    ) {}

    /**
     * The `event` Meta sent, such as `connect` or `terminate`.
     */
    abstract public function event(): string;

    public function isUserInitiated(): bool
    {
        return $this->direction === CallDirection::UserInitiated;
    }

    public function dedupeKey(): string
    {
        return "call:{$this->id}:{$this->event()}";
    }
}

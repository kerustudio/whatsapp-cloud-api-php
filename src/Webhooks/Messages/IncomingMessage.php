<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A message a WhatsApp user sent, with when WhatsApp received it, the sender, and the group
 * it was sent in, if any. The sender has a BSUID, and a phone number when they share it. Meta
 * retries webhooks for up to 7 days, so the same message can arrive more than once with the
 * same {@see $id}.
 */
abstract class IncomingMessage implements Update
{
    public readonly string $id;

    public readonly ?DateTimeImmutable $sentAt;

    public readonly ?User $from;

    public readonly ?Group $group;

    public readonly ?Context $context;

    public readonly ?Referral $referral;

    /** @var array<string, mixed> */
    public readonly array $raw;

    public function __construct(Envelope $envelope)
    {
        $this->id = $envelope->id;
        $this->sentAt = $envelope->sentAt;
        $this->from = $envelope->from;
        $this->group = $envelope->group;
        $this->context = $envelope->context;
        $this->referral = $envelope->referral;
        $this->raw = $envelope->raw;
    }

    /**
     * The message `type`, such as `text` or `interactive`.
     */
    public function type(): string
    {
        $type = $this->raw['type'] ?? null;

        return is_string($type) ? $type : 'unknown';
    }

    public function isInGroup(): bool
    {
        return $this->group instanceof Group;
    }

    /**
     * Where a reply goes: the group the message was sent in, or else its sender, as in
     * `Text::to($message->chat())`.
     *
     * @throws UnexpectedResponse when the webhook named neither, which Meta doesn't send
     */
    public function chat(): User|Group
    {
        return $this->group ?? $this->from ?? throw UnexpectedResponse::missing('message sender', $this->raw);
    }

    /**
     * The business message this one replies to, if any.
     */
    public function repliesTo(): ?string
    {
        return $this->context?->messageId;
    }

    public function dedupeKey(): string
    {
        return "message:{$this->id}:{$this->type()}";
    }
}

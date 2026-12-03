<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Identity\Recipient;

/**
 * Pins or unpins a message in a group your business administers. A group holds up to 3
 * pinned messages; pinning a fourth unpins the oldest. Meta confirms it with a `sent`
 * status only.
 *
 *     Pin::to($group)->pin($messageId, days: 7);
 *     Pin::to($group)->unpin($messageId);
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/groups/groups-messaging#pin-and-unpin-group-message
 */
final class Pin extends Message implements SendableToGroup
{
    public const MAX_DAYS = 30;

    private ?string $messageId = null;

    private ?int $days = null;

    /**
     * Pins the message for 1 to 30 days.
     */
    public function pin(string $messageId, int $days): static
    {
        if ($days < 1 || $days > self::MAX_DAYS) {
            throw InvalidMessage::invalid('pin duration', 'must be between 1 and '.self::MAX_DAYS." days, not {$days}");
        }

        $message = clone $this;
        $message->messageId = $messageId;
        $message->days = $days;

        return $message;
    }

    public function unpin(string $messageId): static
    {
        $message = clone $this;
        $message->messageId = $messageId;
        $message->days = null;

        return $message;
    }

    public function type(): string
    {
        return 'pin';
    }

    public function toArray(): array
    {
        if ($this->recipient() instanceof Recipient && ! $this->recipient()->isGroup()) {
            throw InvalidMessage::groupsOnly($this);
        }

        return parent::toArray();
    }

    protected function content(): array
    {
        if ($this->messageId === null || trim($this->messageId) === '') {
            throw InvalidMessage::missing('message ID to pin or unpin', $this);
        }

        return $this->days === null
            ? ['type' => 'unpin', 'message_id' => $this->messageId]
            : ['type' => 'pin', 'message_id' => $this->messageId, 'expiration_days' => $this->days];
    }
}

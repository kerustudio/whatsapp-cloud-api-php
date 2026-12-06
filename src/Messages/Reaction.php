<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;

final class Reaction extends Message
{
    private ?string $messageId = null;

    private ?string $emoji = null;

    /**
     * Reacts to a message the user sent, up to 30 days old. Use {@see remove()} to take a
     * reaction back.
     */
    public function react(string $messageId, string $emoji): self
    {
        if ($emoji === '') {
            throw InvalidMessage::missing('emoji', $this);
        }

        return $this->on($messageId, $emoji);
    }

    /**
     * Removes your reaction from the message, by reacting with an empty emoji.
     */
    public function remove(string $messageId): self
    {
        return $this->on($messageId, '');
    }

    private function on(string $messageId, string $emoji): self
    {
        $message = clone $this;
        $message->messageId = $messageId;
        $message->emoji = $emoji;

        return $message;
    }

    public function type(): string
    {
        return 'reaction';
    }

    protected function content(): array
    {
        if ($this->messageId === null || $this->emoji === null) {
            throw InvalidMessage::missing('message ID and emoji', $this);
        }

        return ['message_id' => $this->messageId, 'emoji' => $this->emoji];
    }
}

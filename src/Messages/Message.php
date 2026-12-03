<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnsupportedInGroups;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\Recipient;
use KeruStudio\WhatsAppCloudApi\Identity\User;

/**
 * An outgoing message. Builders are immutable: every method returns a changed copy.
 */
abstract class Message
{
    private ?Recipient $recipient = null;

    private ?string $replyTo = null;

    final public function __construct() {}

    public static function to(Recipient|User|Group|Bsuid|string $recipient): static
    {
        return (new static)->withRecipient($recipient);
    }

    /**
     * A message without a recipient yet, such as a reply that a handler addresses later.
     */
    public static function make(): static
    {
        return new static;
    }

    public function withRecipient(Recipient|User|Group|Bsuid|string $recipient): static
    {
        $message = clone $this;
        $message->recipient = Recipient::from($recipient);

        return $message;
    }

    /**
     * Shows this message as a reply to one the user sent.
     */
    public function replyTo(string $messageId): static
    {
        $message = clone $this;
        $message->replyTo = $messageId;

        return $message;
    }

    public function recipient(): ?Recipient
    {
        return $this->recipient;
    }

    public function repliesTo(): ?string
    {
        return $this->replyTo;
    }

    /**
     * The message `type`, which also names the object holding its content.
     */
    abstract public function type(): string;

    /**
     * How errors name this kind of message, such as `text` or `list`.
     */
    public function describe(): string
    {
        return $this->type();
    }

    /**
     * The object, or for contacts the list, stored under the message type.
     *
     * @return array<array-key, mixed>
     */
    abstract protected function content(): array;

    /**
     * The request body for the Messages API. Fails for messages WhatsApp would refuse, such
     * as one without a recipient, or an interactive message to a group.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if (! $this->recipient instanceof Recipient) {
            throw InvalidMessage::withoutRecipient($this);
        }

        if ($this->recipient->isGroup() && ! $this instanceof SendableToGroup) {
            throw UnsupportedInGroups::message($this);
        }

        $body = ['messaging_product' => 'whatsapp', ...$this->recipient->toArray()];

        if ($this->replyTo !== null) {
            $body['context'] = ['message_id' => $this->replyTo];
        }

        return [...$body, 'type' => $this->type(), $this->type() => $this->content()];
    }
}

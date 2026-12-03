<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

/**
 * A reaction to a business message, or its removal: removed reactions have no emoji.
 */
final class ReactionMessage extends IncomingMessage
{
    public function __construct(Envelope $envelope, public readonly ?string $messageId, public readonly ?string $emoji)
    {
        parent::__construct($envelope);
    }

    public function isRemoval(): bool
    {
        return $this->emoji === null;
    }
}

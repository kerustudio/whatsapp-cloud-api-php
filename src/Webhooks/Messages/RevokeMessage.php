<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

/**
 * The user deleted a message they sent.
 */
final class RevokeMessage extends IncomingMessage
{
    public function __construct(Envelope $envelope, public readonly ?string $originalMessageId)
    {
        parent::__construct($envelope);
    }
}

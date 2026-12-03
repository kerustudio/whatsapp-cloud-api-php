<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

/**
 * The user edited a message they sent. The edited message holds its new content.
 */
final class EditMessage extends IncomingMessage
{
    public function __construct(Envelope $envelope, public readonly ?string $originalMessageId, public readonly IncomingMessage $edited)
    {
        parent::__construct($envelope);
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

/**
 * A tap on a reply button of an interactive message.
 */
final class ButtonReply extends IncomingMessage
{
    public function __construct(Envelope $envelope, public readonly string $buttonId, public readonly ?string $title)
    {
        parent::__construct($envelope);
    }
}

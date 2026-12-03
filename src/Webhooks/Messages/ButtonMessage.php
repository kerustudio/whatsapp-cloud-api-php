<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

/**
 * A tap on a template's quick reply button. The payload is the one sent with the template.
 */
final class ButtonMessage extends IncomingMessage
{
    public function __construct(Envelope $envelope, public readonly ?string $text, public readonly ?string $payload)
    {
        parent::__construct($envelope);
    }
}

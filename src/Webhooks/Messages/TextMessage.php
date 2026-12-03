<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

final class TextMessage extends IncomingMessage
{
    public function __construct(Envelope $envelope, public readonly string $body)
    {
        parent::__construct($envelope);
    }
}

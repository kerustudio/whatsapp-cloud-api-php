<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

final class DocumentMessage extends IncomingMessage
{
    public function __construct(Envelope $envelope, public readonly ReceivedMedia $media, public readonly ?string $filename)
    {
        parent::__construct($envelope);
    }
}

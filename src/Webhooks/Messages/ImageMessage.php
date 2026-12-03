<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

final class ImageMessage extends IncomingMessage
{
    public function __construct(Envelope $envelope, public readonly ReceivedMedia $media)
    {
        parent::__construct($envelope);
    }
}

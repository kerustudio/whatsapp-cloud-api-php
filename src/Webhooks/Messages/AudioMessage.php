<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

final class AudioMessage extends IncomingMessage
{
    /**
     * @param  bool  $voice  whether the user recorded it as a voice message
     */
    public function __construct(Envelope $envelope, public readonly ReceivedMedia $media, public readonly bool $voice)
    {
        parent::__construct($envelope);
    }
}

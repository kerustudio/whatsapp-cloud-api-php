<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

final class Sticker extends MediaMessage
{
    public function type(): string
    {
        return 'sticker';
    }
}

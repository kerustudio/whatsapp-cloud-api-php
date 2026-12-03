<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

use KeruStudio\WhatsAppCloudApi\Messages\Concerns\HasCaption;

final class Image extends MediaMessage implements SendableToGroup
{
    use HasCaption;

    public function type(): string
    {
        return 'image';
    }

    protected function extra(): array
    {
        return $this->captionField();
    }
}

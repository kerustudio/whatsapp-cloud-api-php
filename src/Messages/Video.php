<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

use KeruStudio\WhatsAppCloudApi\Messages\Concerns\HasCaption;

final class Video extends MediaMessage implements SendableToGroup
{
    use HasCaption;

    public function type(): string
    {
        return 'video';
    }

    protected function extra(): array
    {
        return $this->captionField();
    }
}

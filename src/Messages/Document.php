<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

use KeruStudio\WhatsAppCloudApi\Messages\Concerns\HasCaption;

final class Document extends MediaMessage implements SendableToGroup
{
    use HasCaption;

    private ?string $filename = null;

    /**
     * The name shown to the user. WhatsApp picks the file icon from its extension.
     */
    public function filename(string $filename): self
    {
        $message = clone $this;
        $message->filename = $filename;

        return $message;
    }

    public function type(): string
    {
        return 'document';
    }

    protected function extra(): array
    {
        return $this->filename === null ? $this->captionField() : [...$this->captionField(), 'filename' => $this->filename];
    }
}

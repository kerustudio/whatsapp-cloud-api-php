<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;

final class Text extends Message implements SendableToGroup
{
    public const MAX_LENGTH = 4096;

    private string $body = '';

    private bool $previewUrl = false;

    public function body(string $body): self
    {
        if (mb_strlen($body) > self::MAX_LENGTH) {
            throw InvalidMessage::tooLong('text body', self::MAX_LENGTH);
        }

        $message = clone $this;
        $message->body = $body;

        return $message;
    }

    /**
     * Shows a preview of the first link in the body, when WhatsApp can fetch one.
     */
    public function withLinkPreview(bool $preview = true): self
    {
        $message = clone $this;
        $message->previewUrl = $preview;

        return $message;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function type(): string
    {
        return 'text';
    }

    protected function content(): array
    {
        if ($this->body === '') {
            throw InvalidMessage::missing('body', $this);
        }

        return $this->previewUrl ? ['body' => $this->body, 'preview_url' => true] : ['body' => $this->body];
    }
}

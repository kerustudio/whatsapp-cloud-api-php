<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Media\Media;

abstract class MediaMessage extends Message
{
    private ?Media $media = null;

    /**
     * An uploaded media ID, or a URL: strings starting with http are read as URLs.
     */
    public function media(Media|string $media): static
    {
        $message = clone $this;
        $message->media = match (true) {
            $media instanceof Media => $media,
            str_starts_with($media, 'http://'), str_starts_with($media, 'https://') => Media::url($media),
            default => Media::id($media),
        };

        return $message;
    }

    public function getMedia(): ?Media
    {
        return $this->media;
    }

    /**
     * Fields the message type adds next to its media, such as a caption.
     *
     * @return array<string, mixed>
     */
    protected function extra(): array
    {
        return [];
    }

    protected function content(): array
    {
        if (! $this->media instanceof Media) {
            throw InvalidMessage::missing('media ID or URL', $this);
        }

        return [...$this->media->toArray(), ...$this->extra()];
    }
}

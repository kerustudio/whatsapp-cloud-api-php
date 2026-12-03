<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

final class Audio extends MediaMessage implements SendableToGroup
{
    private bool $voice = false;

    /**
     * Sends the audio as a voice message. Voice messages must be Ogg files encoded with OPUS.
     */
    public function asVoiceMessage(bool $voice = true): self
    {
        $message = clone $this;
        $message->voice = $voice;

        return $message;
    }

    public function type(): string
    {
        return 'audio';
    }

    protected function extra(): array
    {
        return $this->voice ? ['voice' => true] : [];
    }
}

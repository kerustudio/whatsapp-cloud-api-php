<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Concerns;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;

trait HasCaption
{
    private ?string $caption = null;

    public function caption(string $caption): static
    {
        if (mb_strlen($caption) > 1024) {
            throw InvalidMessage::tooLong('caption', 1024);
        }

        $message = clone $this;
        $message->caption = $caption;

        return $message;
    }

    public function getCaption(): ?string
    {
        return $this->caption;
    }

    /**
     * @return array{caption?: string}
     */
    protected function captionField(): array
    {
        return $this->caption === null ? [] : ['caption' => $this->caption];
    }
}

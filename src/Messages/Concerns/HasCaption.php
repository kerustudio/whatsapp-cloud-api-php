<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Concerns;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

trait HasCaption
{
    private ?string $caption = null;

    public function caption(string $caption): static
    {
        $message = clone $this;
        $message->caption = Assert::text($caption, 1024, 'caption');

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

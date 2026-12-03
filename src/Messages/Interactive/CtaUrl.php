<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Concerns\HasFooter;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * A button that opens a URL, so long or tracking URLs stay out of the message text.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/interactive-cta-url-messages
 */
final class CtaUrl extends InteractiveMessage
{
    use HasFooter;

    private ?string $label = null;

    private ?string $url = null;

    /**
     * A text header, or media by public URL: Meta documents only URLs for these headers.
     */
    public function header(Header $header): self
    {
        if ($header->media?->isUrl() === false) {
            throw InvalidMessage::invalid('call-to-action header', 'needs a public media URL, not a media ID');
        }

        $message = clone $this;
        $message->header = $header;

        return $message;
    }

    public function button(string $label, string $url): self
    {
        $message = clone $this;
        $message->label = Assert::text($label, 20, 'button label');
        $message->url = Assert::url($url, 'button URL');

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'cta_url';
    }

    protected function action(): array
    {
        if ($this->label === null || $this->url === null) {
            throw InvalidMessage::missing('button', $this);
        }

        return ['name' => 'cta_url', 'parameters' => ['display_text' => $this->label, 'url' => $this->url]];
    }
}

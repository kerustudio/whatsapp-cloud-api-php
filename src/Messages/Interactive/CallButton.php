<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * A message with a button that calls the sending number. Outside the customer service window,
 * a template call button is needed instead.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/call-button-messages-deep-links
 */
final class CallButton extends InteractiveMessage
{
    public const MAX_DISPLAY_TEXT_LENGTH = 20;

    public const MAX_TTL_MINUTES = 43200;

    public const MAX_PAYLOAD_LENGTH = 512;

    private ?string $displayText = null;

    private ?int $ttlMinutes = null;

    private ?string $payload = null;

    /**
     * The button's label, up to 20 characters. WhatsApp shows "Call Now" without one.
     */
    public function displayText(string $text): self
    {
        $message = clone $this;
        $message->displayText = Assert::text($text, self::MAX_DISPLAY_TEXT_LENGTH, 'call button text');

        return $message;
    }

    /**
     * How long the button works, from 1 minute to 30 days. WhatsApp uses 7 days without one.
     */
    public function ttl(int $minutes): self
    {
        $message = clone $this;
        $message->ttlMinutes = Assert::range($minutes, 1, self::MAX_TTL_MINUTES, 'call button time to live');

        return $message;
    }

    /**
     * A string for your own tracking, returned as `cta_payload` in the call's connect and
     * terminate webhooks. Up to 512 characters.
     */
    public function payload(string $payload): self
    {
        $message = clone $this;
        $message->payload = Assert::text($payload, self::MAX_PAYLOAD_LENGTH, 'call button payload');

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'voice_call';
    }

    protected function action(): array
    {
        $parameters = array_filter([
            'display_text' => $this->displayText,
            'ttl_minutes' => $this->ttlMinutes,
            'payload' => $this->payload,
        ], static fn (string|int|null $value): bool => $value !== null);

        return $parameters === [] ? ['name' => 'voice_call'] : ['name' => 'voice_call', 'parameters' => $parameters];
    }
}

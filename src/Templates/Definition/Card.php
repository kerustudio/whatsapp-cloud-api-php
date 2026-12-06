<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;

/**
 * One card of a carousel template: an image, video or product header, with optional body text
 * and buttons. Cards make up a {@see Carousel}.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/marketing-templates/media-card-carousel-templates
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/catalogs/product-card-carousel-template-messages
 */
final readonly class Card
{
    public const MAX_BODY_LENGTH = 160;

    public const MAX_BUTTONS = 2;

    private const MEDIA_CARD_BUTTONS = ['QUICK_REPLY', 'URL', 'PHONE_NUMBER'];

    private const PRODUCT_CARD_BUTTONS = ['SPM', 'URL'];

    /**
     * @param  list<Button>  $buttons
     */
    private function __construct(
        private Header $header,
        private ?Body $body = null,
        private array $buttons = [],
    ) {}

    /**
     * @param  string  $handle  a sample uploaded with the Resumable Upload API
     */
    public static function image(string $handle): self
    {
        return new self(Header::image($handle));
    }

    public static function video(string $handle): self
    {
        return new self(Header::video($handle));
    }

    /**
     * A product chosen at send time, with a "View" or URL button.
     */
    public static function product(): self
    {
        return new self(Header::product());
    }

    /**
     * Text of up to 160 characters under the header. Every card of a carousel has it, or none
     * does.
     *
     * @param  array<array-key, string>  $examples
     */
    public function body(string $text, array $examples = []): self
    {
        Guard::text($text, self::MAX_BODY_LENGTH, 'card body text');

        return new self($this->header, Body::text($text, $examples), $this->buttons);
    }

    /**
     * Media cards take up to 2 quick reply, URL or phone number buttons. Product cards take
     * one "View" ({@see Button::singleProduct()}) or URL button.
     */
    public function buttons(Button ...$buttons): self
    {
        $buttons = array_values($buttons);
        $allowed = $this->isProduct() ? self::PRODUCT_CARD_BUTTONS : self::MEDIA_CARD_BUTTONS;

        if ($this->isProduct() && count($buttons) !== 1) {
            throw InvalidRequest::invalid('product card', 'takes exactly one button');
        }

        if ($buttons === [] || count($buttons) > self::MAX_BUTTONS) {
            throw InvalidRequest::count('card buttons', 1, self::MAX_BUTTONS);
        }

        foreach ($buttons as $button) {
            if (! in_array($button->type, $allowed, true)) {
                throw InvalidRequest::invalid("card button [{$button->type}]", 'must be one of: '.implode(', ', $allowed));
            }
        }

        return new self($this->header, $this->body, $buttons);
    }

    public function isProduct(): bool
    {
        return $this->header->format === 'PRODUCT';
    }

    public function hasButtons(): bool
    {
        return $this->buttons !== [];
    }

    public function parameterFormat(): ?ParameterFormat
    {
        return $this->body?->parameterFormat();
    }

    /**
     * What the card is made of, which must be the same on every card.
     */
    public function layout(): string
    {
        $buttons = array_map(static fn (Button $button): string => $button->type, $this->buttons);

        return implode('|', [$this->header->format, $this->body instanceof Body ? 'BODY' : '', ...$buttons]);
    }

    /**
     * @return array{components: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        $components = [$this->header->toArray()];

        if ($this->body instanceof Body) {
            $components[] = $this->body->toArray();
        }

        if ($this->buttons !== []) {
            $components[] = ['type' => 'BUTTONS', 'buttons' => array_map(static fn (Button $button): array => $button->toArray(), $this->buttons)];
        }

        return ['components' => $components];
    }
}

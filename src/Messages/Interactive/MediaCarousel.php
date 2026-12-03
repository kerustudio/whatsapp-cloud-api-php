<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * Two to ten horizontally scrolling cards, each with an image or video. Every card needs
 * the same buttons: one URL button each, or the same number of quick replies each.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/interactive-media-carousel-messages
 */
final class MediaCarousel extends InteractiveMessage
{
    public const MIN_CARDS = 2;

    public const MAX_CARDS = 10;

    /** @var list<CarouselCard> */
    private array $cards = [];

    public function card(CarouselCard $card): self
    {
        $cards = [...$this->cards, $card];

        Assert::count($cards, 1, self::MAX_CARDS, 'carousel cards');

        if ($card->buttonLayout() !== $cards[0]->buttonLayout()) {
            throw InvalidMessage::invalid('carousel cards', 'must all have the same type and number of buttons');
        }

        $message = clone $this;
        $message->cards = $cards;

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'carousel';
    }

    protected function action(): array
    {
        Assert::count($this->cards, self::MIN_CARDS, self::MAX_CARDS, 'carousel cards');

        return ['cards' => array_map(
            static fn (CarouselCard $card, int $index): array => $card->toArray($index),
            $this->cards,
            array_keys($this->cards),
        )];
    }
}

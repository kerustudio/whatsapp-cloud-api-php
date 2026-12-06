<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;

/**
 * The cards of a carousel template, all built alike. Media carousels define exactly the cards
 * they send, 2 to 10. Product carousels define two cards and send up to 10.
 */
final readonly class Carousel implements Component
{
    public const MIN_CARDS = 2;

    public const MAX_CARDS = 10;

    public const PRODUCT_CARDS = 2;

    /**
     * @param  list<Card>  $cards
     */
    private function __construct(private array $cards) {}

    public static function of(Card ...$cards): self
    {
        $cards = array_values($cards);
        $isProduct = $cards !== [] && $cards[0]->isProduct();

        if ($isProduct && count($cards) !== self::PRODUCT_CARDS) {
            throw InvalidRequest::invalid('product carousel', 'is defined with exactly '.self::PRODUCT_CARDS.' cards');
        }

        if (count($cards) < self::MIN_CARDS || count($cards) > self::MAX_CARDS) {
            throw InvalidRequest::count('carousel cards', self::MIN_CARDS, self::MAX_CARDS);
        }

        foreach ($cards as $card) {
            if ($card->layout() !== $cards[0]->layout()) {
                throw InvalidRequest::invalid('carousel cards', 'must all have the same header type, body and buttons');
            }

            if ($card->isProduct() && ! $card->hasButtons()) {
                throw InvalidRequest::invalid('product card', 'needs a "View" or URL button');
            }
        }

        self::sharedParameterFormat($cards);

        return new self($cards);
    }

    public function type(): string
    {
        return 'CAROUSEL';
    }

    public function parameterFormat(): ?ParameterFormat
    {
        return self::sharedParameterFormat($this->cards);
    }

    public function toArray(): array
    {
        return ['type' => 'CAROUSEL', 'cards' => array_map(static fn (Card $card): array => $card->toArray(), $this->cards)];
    }

    /**
     * @param  list<Card>  $cards
     */
    private static function sharedParameterFormat(array $cards): ?ParameterFormat
    {
        $formats = array_unique(array_filter(
            array_map(static fn (Card $card): ?string => $card->parameterFormat()?->value, $cards),
            is_string(...),
        ));

        if (count($formats) > 1) {
            throw InvalidRequest::invalid('carousel cards', 'mix named and positional variables');
        }

        return $formats === [] ? null : ParameterFormat::from(reset($formats));
    }
}

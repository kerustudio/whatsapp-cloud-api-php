<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * Two to ten products from one catalog as horizontally scrolling cards. No header, footer
 * or buttons.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/catalogs/interactive-product-carousel-messages
 */
final class ProductCarousel extends InteractiveMessage
{
    public const MIN_CARDS = 2;

    public const MAX_CARDS = 10;

    private ?string $catalogId = null;

    /** @var list<string> */
    private array $productRetailerIds = [];

    /**
     * The products to show, each on its own card, in order.
     */
    public function products(string $catalogId, string ...$productRetailerIds): self
    {
        Assert::count($productRetailerIds, self::MIN_CARDS, self::MAX_CARDS, 'carousel products');

        $message = clone $this;
        $message->catalogId = Assert::filled($catalogId, 'catalog ID');
        $message->productRetailerIds = array_values(array_map(
            static fn (string $id): string => Assert::filled($id, 'product retailer ID'),
            $productRetailerIds,
        ));

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'carousel';
    }

    protected function action(): array
    {
        $catalogId = $this->catalogId ?? throw InvalidMessage::missing('products', $this);

        return ['cards' => array_map(
            static fn (string $productRetailerId, int $index): array => [
                'card_index' => $index,
                'type' => 'product',
                'action' => ['product_retailer_id' => $productRetailerId, 'catalog_id' => $catalogId],
            ],
            $this->productRetailerIds,
            array_keys($this->productRetailerIds),
        )];
    }
}

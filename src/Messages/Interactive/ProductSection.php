<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * A titled group of products in a product list.
 */
final readonly class ProductSection
{
    public const MAX_TITLE_LENGTH = 24;

    public const MAX_PRODUCTS = 30;

    /** @var list<string> */
    public array $productRetailerIds;

    public function __construct(
        public ?string $title,
        string ...$productRetailerIds,
    ) {
        if ($title !== null) {
            Assert::text($title, self::MAX_TITLE_LENGTH, 'section title');
        }

        if ($productRetailerIds === []) {
            throw InvalidMessage::invalid('product section', 'needs at least one product');
        }

        $this->productRetailerIds = array_values(array_map(
            static fn (string $id): string => Assert::filled($id, 'product retailer ID'),
            $productRetailerIds,
        ));
    }

    /**
     * Sections shown together hold up to 30 products, and need titles when there are several.
     *
     * @param  list<self>  $sections
     */
    public static function assertFitTogether(array $sections): void
    {
        $products = array_merge(...array_map(static fn (self $section): array => $section->productRetailerIds, $sections));
        Assert::count($products, 1, self::MAX_PRODUCTS, 'products across sections');

        if (count($sections) > 1 && in_array(null, array_column($sections, 'title'), true)) {
            throw InvalidMessage::invalid('product sections', 'each need a title when there are several');
        }
    }

    /**
     * @return array{title?: string, product_items: list<array{product_retailer_id: string}>}
     */
    public function toArray(): array
    {
        $items = array_map(static fn (string $id): array => ['product_retailer_id' => $id], $this->productRetailerIds);

        return $this->title === null ? ['product_items' => $items] : ['title' => $this->title, 'product_items' => $items];
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * What an incoming message relates to: the business message it answers, the product it asks
 * about, or that it was forwarded.
 */
final readonly class Context
{
    public function __construct(
        public ?string $messageId,
        public ?string $from,
        public bool $forwarded,
        public bool $frequentlyForwarded,
        public ?string $productCatalogId,
        public ?string $productRetailerId,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $product = Data::object($data, 'referred_product');

        return new self(
            Data::string($data, 'id'),
            Data::string($data, 'from'),
            Data::bool($data, 'forwarded'),
            Data::bool($data, 'frequently_forwarded'),
            Data::string($product, 'catalog_id'),
            Data::string($product, 'product_retailer_id'),
        );
    }
}

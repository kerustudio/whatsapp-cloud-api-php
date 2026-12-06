<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Concerns\HasFooter;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * One product from your catalog, which the user can view and add to a cart. It can only be
 * sent within a conversation the user started. Body text is optional.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/catalogs/single-product-messages
 */
final class Product extends InteractiveMessage
{
    use HasFooter;

    private ?string $catalogId = null;

    private ?string $productRetailerId = null;

    public function product(string $catalogId, string $productRetailerId): self
    {
        $message = clone $this;
        $message->catalogId = Assert::filled($catalogId, 'catalog ID');
        $message->productRetailerId = Assert::filled($productRetailerId, 'product retailer ID');

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'product';
    }

    protected function requiresBody(): bool
    {
        return false;
    }

    protected function action(): array
    {
        if ($this->catalogId === null || $this->productRetailerId === null) {
            throw InvalidMessage::missing('product', $this);
        }

        return ['catalog_id' => $this->catalogId, 'product_retailer_id' => $this->productRetailerId];
    }
}

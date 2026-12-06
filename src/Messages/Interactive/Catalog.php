<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Concerns\HasFooter;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * A "View catalog" button that opens your whole catalog in WhatsApp.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/catalogs/catalog-messages
 */
final class Catalog extends InteractiveMessage
{
    use HasFooter;

    private ?string $thumbnailProductId = null;

    /**
     * The product whose image heads the message. Without one, Meta uses the catalog's first
     * product.
     *
     * @param  string  $productRetailerId  the product's SKU, "Content ID" in Commerce Manager
     */
    public function thumbnail(string $productRetailerId): self
    {
        $message = clone $this;
        $message->thumbnailProductId = Assert::filled($productRetailerId, 'thumbnail product retailer ID');

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'catalog_message';
    }

    protected function action(): array
    {
        $action = ['name' => 'catalog_message'];

        if ($this->thumbnailProductId !== null) {
            $action['parameters'] = ['thumbnail_product_retailer_id' => $this->thumbnailProductId];
        }

        return $action;
    }
}

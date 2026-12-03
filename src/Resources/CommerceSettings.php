<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\CommerceSettingsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\CommerceSettingsInfo;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The shopping cart and catalog storefront of the client's phone number.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/catalogs/set-commerce-settings
 */
final readonly class CommerceSettings implements CommerceSettingsContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    public function retrieve(): CommerceSettingsInfo
    {
        $data = $this->transporter->request(Payload::get($this->path()));

        return CommerceSettingsInfo::from(Data::objects($data, 'data')[0] ?? []);
    }

    /**
     * Shows or hides the cart buttons in chats, the catalog and product details.
     */
    public function setCartEnabled(bool $enabled): void
    {
        $this->transporter->request(Payload::post($this->path(), query: ['is_cart_enabled' => $this->flag($enabled)]));
    }

    /**
     * Shows or hides the storefront icon and catalog buttons. Hidden catalogs break catalog
     * links and "View catalog" buttons already sent.
     */
    public function setCatalogVisible(bool $visible): void
    {
        $this->transporter->request(Payload::post($this->path(), query: ['is_catalog_visible' => $this->flag($visible)]));
    }

    private function path(): string
    {
        return $this->phoneNumberId.'/whatsapp_commerce_settings';
    }

    /**
     * Written as Meta's docs do, rather than as PHP's `1` and empty string.
     */
    private function flag(bool $value): string
    {
        return $value ? 'true' : 'false';
    }
}

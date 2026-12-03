<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers;

/**
 * Whether the phone number shows a shopping cart and its catalog storefront.
 */
final readonly class CommerceSettingsInfo
{
    public function __construct(
        public bool $isCartEnabled,
        public bool $isCatalogVisible,
    ) {}

    /**
     * Missing settings take Meta's defaults: cart enabled, catalog hidden.
     *
     * @param  array<string, mixed>  $data  one entry of Meta's `data` list
     */
    public static function from(array $data): self
    {
        return new self(
            ($data['is_cart_enabled'] ?? true) === true,
            ($data['is_catalog_visible'] ?? false) === true,
        );
    }
}

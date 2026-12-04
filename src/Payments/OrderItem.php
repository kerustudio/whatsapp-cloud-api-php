<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * A line of an order: a catalog product by retailer ID, or an item described here with an
 * optional image. Items sold in India without a catalog name their origin and importer.
 */
final readonly class OrderItem
{
    public const MAX_NAME_LENGTH = 60;

    public function __construct(
        public string $name,
        public Amount $amount,
        public int $quantity = 1,
        public ?string $retailerId = null,
        public ?Amount $saleAmount = null,
        public ?string $imageUrl = null,
        public ?string $countryOfOrigin = null,
        public ?string $importerName = null,
        public ?ImporterAddress $importerAddress = null,
    ) {
        Assert::text($name, self::MAX_NAME_LENGTH, 'item name');

        if ($quantity < 1) {
            throw InvalidMessage::invalid('item quantity', "[{$quantity}] is not a positive number");
        }

        if ($retailerId !== null) {
            Assert::filled($retailerId, 'item retailer ID');
        }

        if ($imageUrl !== null) {
            Assert::url($imageUrl, 'item image');
        }
    }

    /**
     * The price per item: the sale price when there is one.
     */
    public function price(): Amount
    {
        return $this->saleAmount ?? $this->amount;
    }

    public function total(): Amount
    {
        return $this->price()->times($this->quantity);
    }

    public function namesImporter(): bool
    {
        return $this->countryOfOrigin !== null && $this->importerName !== null && $this->importerAddress instanceof ImporterAddress;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $item = $this->retailerId === null ? [] : ['retailer_id' => $this->retailerId];
        $item['name'] = $this->name;

        if ($this->imageUrl !== null) {
            $item['image'] = ['link' => $this->imageUrl];
        }

        $item['amount'] = $this->amount->toArray();
        $item['quantity'] = $this->quantity;

        if ($this->saleAmount instanceof Amount) {
            $item['sale_amount'] = $this->saleAmount->toArray();
        }

        if ($this->countryOfOrigin !== null) {
            $item['country_of_origin'] = $this->countryOfOrigin;
        }

        if ($this->importerName !== null) {
            $item['importer_name'] = $this->importerName;
        }

        if ($this->importerAddress instanceof ImporterAddress) {
            $item['importer_address'] = $this->importerAddress->toArray();
        }

        return $item;
    }
}

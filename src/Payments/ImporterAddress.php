<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * The address of the company importing an item sold in India without a catalog.
 */
final readonly class ImporterAddress
{
    public function __construct(
        public string $addressLine1,
        public string $city,
        public string $zoneCode,
        public string $postalCode,
        public string $countryCode = 'IN',
        public ?string $addressLine2 = null,
    ) {
        Assert::filled($addressLine1, 'importer address line 1');
        Assert::filled($city, 'importer city');
        Assert::filled($zoneCode, 'importer zone code');
        Assert::filled($postalCode, 'importer postal code');

        if (preg_match('/^[A-Z]{2}$/', $countryCode) !== 1) {
            throw InvalidMessage::invalid('importer country code', "[{$countryCode}] is not a two-letter ISO country code");
        }

        if ($addressLine2 !== null) {
            Assert::filled($addressLine2, 'importer address line 2');
        }
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'address_line1' => $this->addressLine1,
            ...($this->addressLine2 === null ? [] : ['address_line2' => $this->addressLine2]),
            'city' => $this->city,
            'zone_code' => $this->zoneCode,
            'postal_code' => $this->postalCode,
            'country_code' => $this->countryCode,
        ];
    }
}

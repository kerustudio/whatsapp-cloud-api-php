<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * Who receives shipped physical goods in India. It isn't shown to the user. Meta needs it for
 * compliance.
 */
final readonly class Beneficiary
{
    public const COUNTRY = 'India';

    public function __construct(
        public string $name,
        public string $addressLine1,
        public string $city,
        public string $state,
        public string $postalCode,
        public ?string $addressLine2 = null,
    ) {
        Assert::text($name, 200, 'beneficiary name');
        Assert::text($addressLine1, 100, 'beneficiary address line 1');
        Assert::filled($city, 'beneficiary city');
        Assert::filled($state, 'beneficiary state');

        if ($addressLine2 !== null) {
            Assert::text($addressLine2, 100, 'beneficiary address line 2');
        }

        if (preg_match('/^\d{6}$/', $postalCode) !== 1) {
            throw InvalidMessage::invalid('beneficiary postal code', "[{$postalCode}] is not a 6-digit pin code");
        }
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'address_line1' => $this->addressLine1,
            ...($this->addressLine2 === null ? [] : ['address_line2' => $this->addressLine2]),
            'city' => $this->city,
            'state' => $this->state,
            'country' => self::COUNTRY,
            'postal_code' => $this->postalCode,
        ];
    }
}

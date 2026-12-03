<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Contacts;

final readonly class Address
{
    public function __construct(
        public ?string $street = null,
        public ?string $city = null,
        public ?string $state = null,
        public ?string $zip = null,
        public ?string $country = null,
        public ?string $countryCode = null,
        public ?string $type = null,
    ) {}

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return array_filter([
            'street' => $this->street,
            'city' => $this->city,
            'state' => $this->state,
            'zip' => $this->zip,
            'country' => $this->country,
            'country_code' => $this->countryCode,
            'type' => $this->type,
        ], static fn (?string $value): bool => $value !== null);
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Commerce;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A shipping address in the fields of Meta's address messages, which serve India for now.
 * Used to prefill and save addresses, and to read the address a user sends back.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/address-messages
 */
final readonly class DeliveryAddress
{
    public const MAX_PIN_CODE_LENGTH = 6;

    /**
     * Meta's field name for each property.
     */
    private const FIELDS = [
        'name' => 'name',
        'phoneNumber' => 'phone_number',
        'pinCode' => 'in_pin_code',
        'houseNumber' => 'house_number',
        'floorNumber' => 'floor_number',
        'towerNumber' => 'tower_number',
        'buildingName' => 'building_name',
        'address' => 'address',
        'landmarkArea' => 'landmark_area',
        'city' => 'city',
        'state' => 'state',
    ];

    public function __construct(
        public ?string $name = null,
        public ?string $phoneNumber = null,
        public ?string $pinCode = null,
        public ?string $houseNumber = null,
        public ?string $floorNumber = null,
        public ?string $towerNumber = null,
        public ?string $buildingName = null,
        public ?string $address = null,
        public ?string $landmarkArea = null,
        public ?string $city = null,
        public ?string $state = null,
    ) {}

    /**
     * Fields the user left empty are null, so they aren't sent back as values.
     *
     * @param  array<string, mixed>  $data  fields under Meta's names
     */
    public static function from(array $data): self
    {
        return new self(...array_map(static function (string $field) use ($data): ?string {
            $value = Data::string($data, $field);

            return $value === '' ? null : $value;
        }, self::FIELDS));
    }

    /**
     * Whether Meta has an address field of this name, such as `in_pin_code`.
     */
    public static function isField(string $field): bool
    {
        return in_array($field, self::FIELDS, true);
    }

    /**
     * The fields that are set, under Meta's names.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        $fields = [];

        foreach (self::FIELDS as $property => $field) {
            if ($this->{$property} !== null) {
                $fields[$field] = $this->{$property};
            }
        }

        return $fields;
    }
}

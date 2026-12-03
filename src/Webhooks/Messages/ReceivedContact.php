<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\Identities;

/**
 * A contact card a user shared, including the one sent when they tap a request for their
 * phone number.
 */
final readonly class ReceivedContact
{
    /**
     * @param  list<array{phone: ?string, waId: ?string, type: ?string}>  $phones
     * @param  list<string>  $emails
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public ?string $formattedName,
        public array $phones,
        public array $emails,
        public ?string $vcard,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string(Data::object($data, 'name'), 'formatted_name'),
            array_map(static fn (array $phone): array => [
                'phone' => Data::string($phone, 'phone'),
                'waId' => Data::string($phone, 'wa_id'),
                'type' => Data::string($phone, 'type'),
            ], Data::objects($data, 'phones')),
            array_values(array_filter(
                array_map(static fn (array $email): ?string => Data::string($email, 'email'), Data::objects($data, 'emails')),
                static fn (?string $email): bool => $email !== null,
            )),
            Data::string($data, 'vcard'),
            $data,
        );
    }

    /**
     * The first phone number on WhatsApp, normalised to digits, if the card has one.
     */
    public function whatsAppNumber(): ?string
    {
        foreach ($this->phones as $phone) {
            if ($phone['waId'] !== null) {
                return Identities::phone($phone['waId']);
            }
        }

        return null;
    }
}

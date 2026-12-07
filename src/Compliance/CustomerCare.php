<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Compliance;

use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * How customers reach the business's support. The email is under 128 characters, and phone
 * numbers are in international format with the country code.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-phone-number/business-compliance-information-api
 */
final readonly class CustomerCare
{
    private function __construct(
        public string $email,
        public ?string $mobileNumber,
        public ?string $landlineNumber,
    ) {}

    public static function make(string $email, ?string $mobileNumber = null, ?string $landlineNumber = null): self
    {
        return new self(
            Guard::email($email, ComplianceInfo::MAX_EMAIL_LENGTH, 'customer care email'),
            $mobileNumber === null ? null : Guard::filled($mobileNumber, 'customer care mobile number'),
            $landlineNumber === null ? null : Guard::filled($landlineNumber, 'customer care landline number'),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $email = Data::string($data, 'email');

        return $email === null ? null : new self($email, Data::string($data, 'mobile_number'), Data::string($data, 'landline_number'));
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return array_filter([
            'email' => $this->email,
            'mobile_number' => $this->mobileNumber,
            'landline_number' => $this->landlineNumber,
        ], static fn (?string $value): bool => $value !== null);
    }
}

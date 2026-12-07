<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Compliance;

use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * The person who handles customers' grievances. The email is under 128 characters, and phone
 * numbers are in international format with the country code.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-phone-number/business-compliance-information-api
 */
final readonly class GrievanceOfficer
{
    private function __construct(
        public string $name,
        public string $email,
        public ?string $mobileNumber,
        public ?string $landlineNumber,
    ) {}

    public static function make(string $name, string $email, ?string $mobileNumber = null, ?string $landlineNumber = null): self
    {
        return new self(
            Guard::filled($name, 'grievance officer name'),
            Guard::email($email, ComplianceInfo::MAX_EMAIL_LENGTH, 'grievance officer email'),
            $mobileNumber === null ? null : Guard::filled($mobileNumber, 'grievance officer mobile number'),
            $landlineNumber === null ? null : Guard::filled($landlineNumber, 'grievance officer landline number'),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $name = Data::string($data, 'name');
        $email = Data::string($data, 'email');

        if ($name === null || $email === null) {
            return null;
        }

        return new self($name, $email, Data::string($data, 'mobile_number'), Data::string($data, 'landline_number'));
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'email' => $this->email,
            'mobile_number' => $this->mobileNumber,
            'landline_number' => $this->landlineNumber,
        ], static fn (?string $value): bool => $value !== null);
    }
}

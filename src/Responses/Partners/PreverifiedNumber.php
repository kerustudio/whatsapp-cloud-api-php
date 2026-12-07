<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Partners;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeVerificationStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A phone number verified ahead of Embedded Signup, for a customer to claim. A verification
 * lasts 90 days. The status stays as sent, and {@see status()} reads the known ones.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/pre-verified-numbers
 */
final readonly class PreverifiedNumber
{
    public const FIELDS = 'id,phone_number,code_verification_status,code_verification_time,verification_expiry_time,owner_business';

    public function __construct(
        public string $id,
        public ?string $phoneNumber,
        public ?string $statusValue,
        public ?DateTimeImmutable $verifiedAt = null,
        public ?DateTimeImmutable $expiresAt = null,
        public ?BusinessReference $owner = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'id');

        if ($id === null) {
            return null;
        }

        return new self(
            $id,
            Data::string($data, 'phone_number'),
            Data::string($data, 'code_verification_status'),
            Data::time($data, 'code_verification_time'),
            Data::time($data, 'verification_expiry_time'),
            BusinessReference::from(Data::object($data, 'owner_business')),
        );
    }

    public function status(): ?CodeVerificationStatus
    {
        return CodeVerificationStatus::tryFrom($this->statusValue ?? '');
    }
}

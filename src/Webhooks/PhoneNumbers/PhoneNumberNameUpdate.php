<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\PhoneNumbers;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\ChangeValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\DedupesByContent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * The outcome of a display name review.
 */
final readonly class PhoneNumberNameUpdate implements ChangeValue, Update
{
    use DedupesByContent;

    public const FIELD = 'phone_number_name_update';

    public function __construct(
        public ?string $displayPhoneNumber,
        public ?string $decision,
        public ?string $requestedName,
        public ?string $rejectionReason,
        public ?DateTimeImmutable $at = null,
    ) {}

    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(
            Data::string($value, 'display_phone_number'),
            Data::string($value, 'decision'),
            Data::string($value, 'requested_verified_name'),
            Data::string($value, 'rejection_reason'),
            $at,
        );
    }

    public function isApproved(): bool
    {
        return $this->decision === 'APPROVED';
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts;

use KeruStudio\WhatsAppCloudApi\BusinessAccounts\ReviewStatus;
use KeruStudio\WhatsAppCloudApi\BusinessAccounts\VerificationStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A WhatsApp Business Account: its name, currency, time zone, template namespace, and its
 * review and verification statuses. Enumerated values stay as sent, and {@see ReviewStatus()}
 * and {@see VerificationStatus()} read the known ones. Meta's guide and reference write the
 * verification status in different cases, so it is read in either.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/whatsapp-business-accounts#get-account-data-via-api
 */
final readonly class BusinessAccountInfo
{
    public const FIELDS = 'id,name,status,currency,country,timezone_id,message_template_namespace,account_review_status,business_verification_status,ownership_type,primary_business_location';

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $status,
        public ?string $currency,
        public ?string $country,
        public ?string $timezoneId,
        public ?string $messageTemplateNamespace,
        public ?string $reviewStatusValue,
        public ?string $verificationStatusValue,
        public ?string $ownershipType,
        public ?string $primaryBusinessLocation,
        public array $raw = [],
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
            Data::string($data, 'name'),
            Data::string($data, 'status'),
            Data::string($data, 'currency'),
            Data::string($data, 'country'),
            Data::id($data, 'timezone_id'),
            Data::string($data, 'message_template_namespace'),
            Data::string($data, 'account_review_status'),
            Data::string($data, 'business_verification_status'),
            Data::string($data, 'ownership_type'),
            Data::string($data, 'primary_business_location'),
            $data,
        );
    }

    public function reviewStatus(): ?ReviewStatus
    {
        return ReviewStatus::tryFrom($this->reviewStatusValue ?? '');
    }

    public function verificationStatus(): ?VerificationStatus
    {
        return VerificationStatus::tryFrom(strtoupper($this->verificationStatusValue ?? ''));
    }

    public function isApproved(): bool
    {
        return $this->reviewStatus() === ReviewStatus::Approved;
    }

    public function isBusinessVerified(): bool
    {
        return $this->verificationStatus() === VerificationStatus::Verified;
    }
}

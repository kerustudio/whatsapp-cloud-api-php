<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers;

use KeruStudio\WhatsAppCloudApi\PhoneNumbers\PhoneNumberStatus;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\QualityRating;
use KeruStudio\WhatsAppCloudApi\Responses\Health\HealthStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A business phone number. Enumerated values stay as sent, since Meta's references disagree
 * on some of them, and {@see status()} and {@see quality()} read the known ones.
 */
final readonly class PhoneNumberInfo
{
    /**
     * Fields requested for every phone number.
     */
    public const FIELDS = 'id,display_phone_number,verified_name,status,quality_rating,code_verification_status,name_status,messaging_limit_tier,account_mode,is_official_business_account,country_code,country_dial_code';

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $id,
        public ?string $displayPhoneNumber,
        public ?string $verifiedName,
        public ?string $statusValue,
        public ?string $qualityValue,
        public ?string $codeVerificationStatus,
        public ?string $nameStatus,
        public ?string $messagingLimitTier,
        public ?string $accountMode,
        public bool $isOfficialBusinessAccount,
        public ?string $countryCode,
        public ?string $countryDialCode,
        public ?HealthStatus $healthStatus,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::string($data, 'id');

        if ($id === null) {
            return null;
        }

        $health = Data::object($data, 'health_status');

        return new self(
            $id,
            Data::string($data, 'display_phone_number'),
            Data::string($data, 'verified_name'),
            Data::string($data, 'status'),
            Data::string($data, 'quality_rating'),
            Data::string($data, 'code_verification_status'),
            Data::string($data, 'name_status'),
            Data::string($data, 'messaging_limit_tier'),
            Data::string($data, 'account_mode'),
            Data::bool($data, 'is_official_business_account'),
            Data::string($data, 'country_code'),
            Data::string($data, 'country_dial_code'),
            $health === [] ? null : HealthStatus::from($health),
            $data,
        );
    }

    public function status(): ?PhoneNumberStatus
    {
        return PhoneNumberStatus::tryFrom($this->statusValue ?? '');
    }

    public function quality(): ?QualityRating
    {
        return QualityRating::tryFrom($this->qualityValue ?? '');
    }

    public function isConnected(): bool
    {
        return $this->status() === PhoneNumberStatus::Connected;
    }

    public function isVerified(): bool
    {
        return $this->codeVerificationStatus === 'VERIFIED';
    }
}

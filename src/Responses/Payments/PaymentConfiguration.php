<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Payments;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A payment configuration of the business account, named in order details messages.
 */
final readonly class PaymentConfiguration
{
    public const ACTIVE = 'active';

    public const NEEDS_CONNECTING = 'needs_connecting';

    public const NEEDS_TESTING = 'needs_testing';

    public function __construct(
        public ?string $name,
        public ?string $status,
        public ?string $providerName,
        public ?string $providerMerchantId,
        public ?string $merchantVpa,
        public ?string $merchantCategoryCode,
        public ?string $merchantCategoryDescription,
        public ?string $purposeCode,
        public ?string $purposeDescription,
        public ?DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $updatedAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $category = Data::object($data, 'merchant_category_code');
        $purpose = Data::object($data, 'purpose_code');

        return new self(
            Data::string($data, 'configuration_name'),
            Data::string($data, 'status'),
            Data::string($data, 'provider_name'),
            Data::string($data, 'provider_mid'),
            Data::string($data, 'merchant_vpa'),
            Data::string($category, 'code'),
            Data::string($category, 'description'),
            Data::string($purpose, 'code'),
            Data::string($purpose, 'description'),
            Data::time($data, 'created_timestamp'),
            Data::time($data, 'updated_timestamp'),
        );
    }

    /**
     * Whether the configuration has the status, such as {@see NEEDS_TESTING}. Meta writes
     * statuses as `Needs_Testing` and as `Needs Testing`, and both match.
     */
    public function is(string $status): bool
    {
        return $this->status !== null && strtolower(str_replace(' ', '_', $this->status)) === $status;
    }

    public function isActive(): bool
    {
        return $this->is(self::ACTIVE);
    }
}

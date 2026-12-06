<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The account's volume-based pricing tier for a category and region, from the effective month
 * (`YYYY-MM`). The tier is the volume range, such as `25000001:50000000`.
 */
final readonly class PricingTier
{
    public function __construct(
        public ?string $pricingCategory,
        public ?string $region,
        public ?string $tier,
        public ?string $effectiveMonth,
        public ?DateTimeImmutable $updatedAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'pricing_category'),
            Data::string($data, 'region'),
            Data::string($data, 'tier'),
            Data::string($data, 'effective_month'),
            Data::time($data, 'tier_update_time'),
        );
    }
}

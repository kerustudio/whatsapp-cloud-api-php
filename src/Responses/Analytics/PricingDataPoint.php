<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Analytics;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Analytics\PricingCategory;
use KeruStudio\WhatsAppCloudApi\Analytics\PricingType;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The messages delivered in one period and their approximate cost, in the account's currency,
 * for each breakdown requested. Billed utility and authentication messages carry their volume
 * tier for the country and category, such as `0:750000`. Marketing messages are `0:MAX`, and
 * free messages have none.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/analytics#pricing-analytics
 */
final readonly class PricingDataPoint
{
    private const UNLIMITED = 'MAX';

    public function __construct(
        public ?DateTimeImmutable $start,
        public ?DateTimeImmutable $end,
        public ?string $phoneNumber,
        public ?string $country,
        public ?string $categoryValue,
        public ?string $typeValue,
        public ?string $tier,
        public ?int $volume,
        public ?float $cost,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::time($data, 'start'),
            Data::time($data, 'end'),
            Data::string($data, 'phone_number'),
            Data::string($data, 'country'),
            Data::string($data, 'pricing_category'),
            Data::string($data, 'pricing_type'),
            Data::string($data, 'tier'),
            Data::int($data, 'volume'),
            Data::float($data, 'cost'),
        );
    }

    public function category(): ?PricingCategory
    {
        return PricingCategory::tryFrom($this->categoryValue ?? '');
    }

    public function type(): ?PricingType
    {
        return PricingType::tryFrom($this->typeValue ?? '');
    }

    /**
     * The upper bound of the volume tier, which is the current tier, or null when the tier has
     * no upper bound or there is none.
     */
    public function tierLimit(): ?int
    {
        $limit = $this->tier === null ? null : explode(':', $this->tier)[1] ?? null;

        return $limit === null || $limit === self::UNLIMITED || ! ctype_digit($limit) ? null : (int) $limit;
    }
}

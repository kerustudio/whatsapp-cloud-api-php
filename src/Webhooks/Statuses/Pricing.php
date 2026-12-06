<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Statuses;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * How the message is billed. Meta adds categories and types over time, so they stay strings.
 * Messages sent through the Marketing Messages API have the `marketing_lite` category, or
 * `marketing_lite_dynamic` with a max price. Delivered and read statuses of max price messages
 * carry their estimated cost in the currency's base unit, such as dollars. The invoice is the
 * final charge.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/pricing#metrics-and-billing
 */
final readonly class Pricing
{
    public function __construct(
        public bool $billable,
        public ?string $model,
        public ?string $type,
        public ?string $category,
        public ?string $subtype,
        public ?float $cost = null,
        public ?string $currency = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $cost = Data::object($data, 'cost');

        return new self(
            Data::bool($data, 'billable'),
            Data::string($data, 'pricing_model'),
            Data::string($data, 'type'),
            Data::string($data, 'category'),
            Data::string($data, 'subtype'),
            Data::float($cost, 'amount'),
            Data::string($cost, 'currency'),
        );
    }

    public function sentThroughMarketingMessagesApi(): bool
    {
        return $this->category !== null && str_starts_with($this->category, 'marketing_lite');
    }
}

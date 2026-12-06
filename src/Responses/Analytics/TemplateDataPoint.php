<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Analytics;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * One day of a template's or template group's sends, deliveries, reads and button clicks,
 * with what it cost. Reads and clicks are counted for 7 days after a message is sent. Spend
 * is per delivery and per URL button click as well as in total, and for messages with a max
 * price on their own. Marketing Messages API conversions are kept by Meta's metric name, such
 * as `website_purchases`.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/analytics#template-analytics-cost-and-click-metrics
 */
final readonly class TemplateDataPoint
{
    private const KNOWN_KEYS = ['template_id', 'template_group_id', 'start', 'end', 'sent', 'delivered', 'read', 'clicked', 'cost'];

    /**
     * @param  list<ButtonClicks>  $clicks
     * @param  array<string, int|float>  $conversions
     */
    public function __construct(
        public ?string $id,
        public ?DateTimeImmutable $start,
        public ?DateTimeImmutable $end,
        public ?int $sent,
        public ?int $delivered,
        public ?int $read,
        public array $clicks,
        public ?float $amountSpent,
        public ?float $costPerDelivered,
        public ?float $costPerUrlButtonClick,
        public array $conversions,
        public ?float $amountSpentAtMaxPrice = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $costs = [];

        foreach (Data::objects($data, 'cost') as $cost) {
            $costs[Data::string($cost, 'type') ?? ''] = Data::float($cost, 'value');
        }

        return new self(
            Data::id($data, 'template_id') ?? Data::id($data, 'template_group_id'),
            Data::time($data, 'start'),
            Data::time($data, 'end'),
            Data::int($data, 'sent'),
            Data::int($data, 'delivered'),
            Data::int($data, 'read'),
            array_map(ButtonClicks::from(...), Data::objects($data, 'clicked')),
            $costs['amount_spent'] ?? null,
            $costs['cost_per_delivered'] ?? null,
            $costs['cost_per_url_button_click'] ?? null,
            array_filter(
                array_diff_key($data, array_flip(self::KNOWN_KEYS)),
                static fn (mixed $value): bool => is_int($value) || is_float($value),
            ),
            $costs['amount_spent_max_price'] ?? null,
        );
    }
}

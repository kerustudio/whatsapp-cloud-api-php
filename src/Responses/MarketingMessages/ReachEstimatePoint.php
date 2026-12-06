<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The estimated deliveries to a number of users, and the estimated cost per 1,000 deliveries,
 * at one max price. Amounts are in the smallest unit of the account's currency.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/pricing#response-fields
 */
final readonly class ReachEstimatePoint
{
    public function __construct(
        public int $maxPrice,
        public ?int $users,
        public ?int $deliveriesLowerBound,
        public ?int $deliveriesUpperBound,
        public ?float $costLowerBound,
        public ?float $costUpperBound,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $maxPrice = Data::int($data, 'bid_amount');

        return $maxPrice === null ? null : new self(
            $maxPrice,
            Data::int($data, 'users'),
            Data::int($data, 'deliveries_lower_bound'),
            Data::int($data, 'deliveries_upper_bound'),
            Data::float($data, 'cost_lower_bound'),
            Data::float($data, 'cost_upper_bound'),
        );
    }
}

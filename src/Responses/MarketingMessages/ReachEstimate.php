<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Estimated deliveries and costs at several max prices, from past sends. Meta gives them for
 * planning only and doesn't guarantee them.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/pricing#estimate-reach-and-costs
 */
final readonly class ReachEstimate
{
    /**
     * @param  list<ReachEstimatePoint>  $estimates
     */
    public function __construct(
        public ?string $currency,
        public array $estimates,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'waba_currency'),
            array_values(array_filter(
                array_map(ReachEstimatePoint::from(...), Data::objects($data, 'estimates')),
                static fn (?ReachEstimatePoint $point): bool => $point instanceof ReachEstimatePoint,
            )),
        );
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages;

use KeruStudio\WhatsAppCloudApi\MarketingMessages\MaxPrice;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A marketing template's automatic creative optimizations and max price. A template without a
 * max price is charged the published rate.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/marketing-messages/pricing#retrieve-max-price-information
 */
final readonly class TemplateOptimization
{
    public const FIELDS = 'degrees_of_freedom_spec,optimization_spec';

    public function __construct(
        public CreativeFeatureEnrolment $creativeFeatures,
        public ?MaxPrice $maxPrice,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            CreativeFeatureEnrolment::from(Data::object($data, 'degrees_of_freedom_spec')),
            MaxPrice::from(Data::object($data, 'optimization_spec')),
        );
    }
}

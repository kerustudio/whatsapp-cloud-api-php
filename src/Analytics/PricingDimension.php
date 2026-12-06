<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * The breakdowns of pricing analytics. Volume tiers need the tier, pricing category and
 * country together.
 */
enum PricingDimension: string
{
    case Country = 'COUNTRY';
    case Phone = 'PHONE';
    case PricingCategory = 'PRICING_CATEGORY';
    case PricingType = 'PRICING_TYPE';
    case Tier = 'TIER';
}

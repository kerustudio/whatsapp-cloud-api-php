<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * The figures pricing analytics can return. Cost is left out for accounts that share a
 * Solution Partner's credit line.
 */
enum PricingMetric: string
{
    case Cost = 'COST';
    case Volume = 'VOLUME';
}

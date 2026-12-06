<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * Whether a delivered message was billed, free in a customer service window or free tier, or
 * free in a free entry point window.
 */
enum PricingType: string
{
    case Regular = 'REGULAR';
    case FreeCustomerService = 'FREE_CUSTOMER_SERVICE';
    case FreeEntryPoint = 'FREE_ENTRY_POINT';
}

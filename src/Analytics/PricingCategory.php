<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * The rate a delivered message was charged, or `REFERRAL_CONVERSION` for messages in free
 * entry point windows.
 */
enum PricingCategory: string
{
    case Authentication = 'AUTHENTICATION';
    case AuthenticationInternational = 'AUTHENTICATION_INTERNATIONAL';
    case Marketing = 'MARKETING';
    case MarketingLite = 'MARKETING_LITE';
    case Service = 'SERVICE';
    case Utility = 'UTILITY';
    case ReferralConversion = 'REFERRAL_CONVERSION';
}

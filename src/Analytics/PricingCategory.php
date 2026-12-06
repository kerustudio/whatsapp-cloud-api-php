<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * The rate a delivered message was charged, or `REFERRAL_CONVERSION` for messages in free
 * entry point windows. Marketing Messages API messages are `MARKETING_LITE`, or
 * `MARKETING_LITE_DYNAMIC` when their template has a max price.
 */
enum PricingCategory: string
{
    case Authentication = 'AUTHENTICATION';
    case AuthenticationInternational = 'AUTHENTICATION_INTERNATIONAL';
    case Marketing = 'MARKETING';
    case MarketingLite = 'MARKETING_LITE';
    case MarketingLiteDynamic = 'MARKETING_LITE_DYNAMIC';
    case Service = 'SERVICE';
    case Utility = 'UTILITY';
    case ReferralConversion = 'REFERRAL_CONVERSION';
}

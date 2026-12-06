<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

/**
 * The events of the `account_update` webhook.
 */
enum AccountEvent: string
{
    case AccountDeleted = 'ACCOUNT_DELETED';
    case AccountOffboarded = 'ACCOUNT_OFFBOARDED';
    case AccountReconnected = 'ACCOUNT_RECONNECTED';
    case AccountRestricted = 'ACCOUNT_RESTRICTION';
    case AccountViolation = 'ACCOUNT_VIOLATION';
    case AdAccountLinked = 'AD_ACCOUNT_LINKED';
    case AuthenticationRatesEligible = 'AUTH_INTL_PRICE_ELIGIBILITY_UPDATE';
    case PrimaryLocationSet = 'BUSINESS_PRIMARY_LOCATION_COUNTRY_UPDATE';
    case CallingQualityUpdated = 'CALLING_QUALITY_UPDATE';
    case CallingTierUpdated = 'CALLING_TIER_UPDATE';
    case BanUpdated = 'DISABLED_UPDATE';
    case MarketingMessagesTermsSigned = 'MM_LITE_TERMS_SIGNED';
    case PartnerAdded = 'PARTNER_ADDED';
    case PartnerAppInstalled = 'PARTNER_APP_INSTALLED';
    case PartnerAppUninstalled = 'PARTNER_APP_UNINSTALLED';
    case PartnerVerificationUpdated = 'PARTNER_CLIENT_CERTIFICATION_STATUS_UPDATE';
    case PartnerRemoved = 'PARTNER_REMOVED';
    case PricingTierUpdated = 'VOLUME_BASED_PRICING_TIER_UPDATE';
}

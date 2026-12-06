<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * The figures template analytics can return. Clicks count URL and quick reply buttons in
 * marketing and utility templates. Cost is left out for accounts that share a Solution
 * Partner's credit line. The app and website conversions are for businesses onboarded to the
 * Marketing Messages API, and template groups don't report them.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/analytics#template-analytics
 */
enum TemplateMetric: string
{
    case Cost = 'COST';
    case Clicked = 'CLICKED';
    case Delivered = 'DELIVERED';
    case Read = 'READ';
    case Sent = 'SENT';
    case AppActivations = 'APP_ACTIVATIONS';
    case AppAddPaymentInfo = 'APP_ADD_PAYMENT_INFO';
    case AppAddToCart = 'APP_ADD_TO_CART';
    case AppAddToWishlist = 'APP_ADD_TO_WISHLIST';
    case AppCheckoutsInitiated = 'APP_CHECKOUTS_INITIATED';
    case AppCompleteRegistration = 'APP_COMPLETE_REGISTRATION';
    case AppLevelAchieved = 'APP_LEVEL_ACHIEVED';
    case AppOther = 'APP_OTHER';
    case AppPurchases = 'APP_PURCHASES';
    case AppPurchasesConversionValue = 'APP_PURCHASES_CONVERSION_VALUE';
    case AppRate = 'APP_RATE';
    case AppSearch = 'APP_SEARCH';
    case AppTutorialCompletion = 'APP_TUTORIAL_COMPLETION';
    case AppViewContent = 'APP_VIEW_CONTENT';
    case WebsiteAddPaymentInfo = 'WEBSITE_ADD_PAYMENT_INFO';
    case WebsiteAddToCart = 'WEBSITE_ADD_TO_CART';
    case WebsiteAddToWishlist = 'WEBSITE_ADD_TO_WISHLIST';
    case WebsiteCheckoutsInitiated = 'WEBSITE_CHECKOUTS_INITIATED';
    case WebsiteCompleteRegistration = 'WEBSITE_COMPLETE_REGISTRATION';
    case WebsiteCustom = 'WEBSITE_CUSTOM';
    case WebsiteLead = 'WEBSITE_LEAD';
    case WebsitePurchases = 'WEBSITE_PURCHASES';
    case WebsitePurchasesConversionValue = 'WEBSITE_PURCHASES_CONVERSION_VALUE';
    case WebsiteSearch = 'WEBSITE_SEARCH';
    case WebsiteViewContent = 'WEBSITE_VIEW_CONTENT';

    public function isConversion(): bool
    {
        return ! in_array($this, [self::Cost, self::Clicked, self::Delivered, self::Read, self::Sent], true);
    }
}

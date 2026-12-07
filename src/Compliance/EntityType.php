<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Compliance;

/**
 * The legal form of a business, for India's compliance information.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-phone-number/business-compliance-information-api
 */
enum EntityType: string
{
    case LimitedLiabilityPartnership = 'LIMITED_LIABILITY_PARTNERSHIP';
    case SoleProprietorship = 'SOLE_PROPRIETORSHIP';
    case Partnership = 'PARTNERSHIP';
    case PublicCompany = 'PUBLIC_COMPANY';
    case PrivateCompany = 'PRIVATE_COMPANY';
    case Other = 'OTHER';
}

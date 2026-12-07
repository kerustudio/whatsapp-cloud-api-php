<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\PhoneNumbers;

/**
 * The review status of a business phone number's display name.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/display-names
 */
enum NameStatus: string
{
    case Approved = 'APPROVED';
    case AvailableWithoutReview = 'AVAILABLE_WITHOUT_REVIEW';
    case Declined = 'DECLINED';
    case Expired = 'EXPIRED';
    case PendingReview = 'PENDING_REVIEW';
    case None = 'NONE';
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\PhoneNumbers;

/**
 * The progress of a request for Official Business Account status. Meta's guide shows
 * `NOT_STARTED`, which its reference doesn't list.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/official-business-accounts
 */
enum OfficialBusinessStatus: string
{
    case NotStarted = 'NOT_STARTED';
    case Pending = 'PENDING';
    case UnderReview = 'UNDER_REVIEW';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Expired = 'EXPIRED';
    case Cancelled = 'CANCELLED';
}

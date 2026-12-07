<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\BusinessAccounts;

/**
 * The Business Verification status of the portfolio that owns a WhatsApp Business Account.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-account/whatsapp-business-account-api
 */
enum VerificationStatus: string
{
    case Expired = 'EXPIRED';
    case Failed = 'FAILED';
    case Ineligible = 'INELIGIBLE';
    case NotVerified = 'NOT_VERIFIED';
    case Pending = 'PENDING';
    case PendingNeedMoreInfo = 'PENDING_NEED_MORE_INFO';
    case PendingSubmission = 'PENDING_SUBMISSION';
    case Rejected = 'REJECTED';
    case Revoked = 'REVOKED';
    case Verified = 'VERIFIED';
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Partners\Signup;

/**
 * How an Embedded Signup session ended. `FINISH_ONLY_WABA` and `FINISH_GRANT_ONLY_API_ACCESS`
 * come only from version 2 of the flow, which is retired.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/implementation
 */
enum SignupEventType: string
{
    case Finish = 'FINISH';
    case FinishOnlyWaba = 'FINISH_ONLY_WABA';
    case FinishWhatsAppBusinessAppOnboarding = 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING';
    case FinishGrantOnlyApiAccess = 'FINISH_GRANT_ONLY_API_ACCESS';
    case Cancel = 'CANCEL';
    case Error = 'ERROR';
}

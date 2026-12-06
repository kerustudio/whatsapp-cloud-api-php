<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Account;

/**
 * A two-step verification change made in WhatsApp Manager: the PIN changed or set, a request
 * to turn verification off, or that request completed through the reset email.
 */
enum SecurityEvent: string
{
    case PinChanged = 'PIN_CHANGED';
    case PinResetRequested = 'PIN_RESET_REQUEST';
    case PinResetCompleted = 'PIN_REQUEST_SUCCESS';
}

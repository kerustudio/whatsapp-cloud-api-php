<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

/**
 * A payment gateway a payment configuration can be linked to through Meta's onboarding.
 */
enum GatewayProvider: string
{
    case Razorpay = 'razorpay';
    case PayU = 'payu';
    case Zaakpay = 'zaakpay';
}

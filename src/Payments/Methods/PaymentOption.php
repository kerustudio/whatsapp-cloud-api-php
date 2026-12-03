<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

enum PaymentOption: string
{
    /** UPI apps only. UPI payments are limited to ₹5,00,000. */
    case Upi = 'upi';

    /** The payment gateway's web checkout, with the options set up there. */
    case Web = 'web';
}

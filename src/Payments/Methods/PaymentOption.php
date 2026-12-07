<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments\Methods;

/**
 * A payment option a gateway offers at checkout. UPI covers UPI apps only, and UPI payments are
 * limited to ₹5,00,000. Web is the gateway's web checkout, with the options set up there.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/pg
 */
enum PaymentOption: string
{
    case Upi = 'upi';
    case Web = 'web';
}

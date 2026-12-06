<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

/**
 * Where a payment stands, as an order status update reports it or a lookup returns it. A
 * captured payment is paid, and the order bubble shows the "paid" label.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/payments/payments-in/pg#step-6
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Captured = 'captured';

    case Failed = 'failed';
}

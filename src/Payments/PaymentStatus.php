<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

enum PaymentStatus: string
{
    case Pending = 'pending';

    /** Paid; the order bubble shows the "paid" label. */
    case Captured = 'captured';

    case Failed = 'failed';
}

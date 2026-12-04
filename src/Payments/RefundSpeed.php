<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

enum RefundSpeed: string
{
    case Instant = 'instant';
    case Normal = 'normal';
}

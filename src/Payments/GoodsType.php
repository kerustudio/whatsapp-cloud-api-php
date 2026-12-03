<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

enum GoodsType: string
{
    case Digital = 'digital-goods';
    case Physical = 'physical-goods';
}

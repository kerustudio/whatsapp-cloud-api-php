<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * The breakdowns of call analytics.
 */
enum CallDimension: string
{
    case Phone = 'phone';
    case Direction = 'direction';
    case Country = 'country';
}

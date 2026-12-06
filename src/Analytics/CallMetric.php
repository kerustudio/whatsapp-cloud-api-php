<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * The figures call analytics can return. Average duration is in seconds.
 */
enum CallMetric: string
{
    case Count = 'COUNT';
    case Cost = 'COST';
    case AverageDuration = 'AVERAGE_DURATION';
}

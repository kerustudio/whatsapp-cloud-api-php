<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * How much time each data point covers. Messaging analytics name it `DAY` and `MONTH`, while
 * pricing and call analytics name it `DAILY` and `MONTHLY`. Template and group analytics are
 * always daily.
 */
enum Granularity: string
{
    case HalfHour = 'HALF_HOUR';
    case Day = 'DAY';
    case Month = 'MONTH';

    /**
     * The name pricing and call analytics use.
     */
    public function periodic(): string
    {
        return match ($this) {
            self::HalfHour => 'HALF_HOUR',
            self::Day => 'DAILY',
            self::Month => 'MONTHLY',
        };
    }
}

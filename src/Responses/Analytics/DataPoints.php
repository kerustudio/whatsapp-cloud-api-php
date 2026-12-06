<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Analytics;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The data points of an analytics response, which Meta sends either directly or grouped
 * under `data`.
 */
final class DataPoints
{
    /**
     * @param  array<string, mixed>  $analytics
     * @return list<array<string, mixed>>
     */
    public static function in(array $analytics): array
    {
        $points = Data::objects($analytics, 'data_points');

        foreach (Data::objects($analytics, 'data') as $group) {
            array_push($points, ...Data::objects($group, 'data_points'));
        }

        return $points;
    }
}

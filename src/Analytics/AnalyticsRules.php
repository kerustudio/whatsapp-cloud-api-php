<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

use DateTimeInterface;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * Meta's limits on analytics requests: a range that ends after it starts, at most 10
 * templates or template groups, one group, and only the metrics each kind reports.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/analytics
 */
final class AnalyticsRules
{
    public const MAX_TEMPLATES = 10;

    public const MAX_TEMPLATE_GROUPS = 10;

    public static function range(DateTimeInterface $from, DateTimeInterface $to): void
    {
        if ($to <= $from) {
            throw InvalidRequest::invalid('analytics range', 'must end after it starts');
        }
    }

    /**
     * @param  list<string>  $templateIds
     */
    public static function templates(array $templateIds): void
    {
        Guard::count($templateIds, 1, self::MAX_TEMPLATES, 'template IDs');
    }

    /**
     * @param  list<string>  $groupIds
     * @param  list<TemplateMetric>  $metrics
     */
    public static function templateGroups(array $groupIds, array $metrics): void
    {
        Guard::count($groupIds, 1, self::MAX_TEMPLATE_GROUPS, 'template group IDs');

        foreach ($metrics as $metric) {
            if ($metric->isConversion()) {
                throw InvalidRequest::invalid('template group metrics', "can't include {$metric->value}");
            }
        }
    }

    /**
     * @param  list<GroupMetric>  $metrics
     */
    public static function groups(array $metrics): void
    {
        Guard::count($metrics, 1, count(GroupMetric::cases()), 'group metrics');
    }
}

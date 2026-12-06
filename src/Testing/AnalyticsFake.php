<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use DateTimeImmutable;
use DateTimeInterface;
use KeruStudio\WhatsAppCloudApi\Analytics\AnalyticsRules;
use KeruStudio\WhatsAppCloudApi\Analytics\Granularity;
use KeruStudio\WhatsAppCloudApi\Analytics\TemplateProduct;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\AnalyticsContract;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\CallDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\GroupDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\MessagingDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\PricingDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\TemplateDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Page;

/**
 * Analytics that answer with the data points added to them, those starting within the range
 * asked for, and for templates and groups those of the IDs asked for. Breakdowns and filters
 * are left to the data points added.
 */
final class AnalyticsFake implements AnalyticsContract
{
    /** @var list<MessagingDataPoint|PricingDataPoint|CallDataPoint|TemplateDataPoint|GroupDataPoint> */
    private array $points = [];

    private bool $templateAnalyticsConfirmed = false;

    public function add(MessagingDataPoint|PricingDataPoint|CallDataPoint|TemplateDataPoint|GroupDataPoint ...$points): void
    {
        array_push($this->points, ...$points);
    }

    public function messages(DateTimeInterface $from, DateTimeInterface $to, Granularity $granularity, array $phoneNumbers = [], array $countries = [], array $kinds = []): array
    {
        return $this->within(MessagingDataPoint::class, $from, $to);
    }

    public function pricing(DateTimeInterface $from, DateTimeInterface $to, Granularity $granularity, array $dimensions = [], array $metrics = [], array $categories = [], array $types = [], array $phoneNumbers = [], array $countries = []): array
    {
        return $this->within(PricingDataPoint::class, $from, $to);
    }

    public function calls(DateTimeInterface $from, DateTimeInterface $to, Granularity $granularity, array $dimensions = [], array $metrics = [], array $directions = [], array $phoneNumbers = [], array $countries = []): array
    {
        return $this->within(CallDataPoint::class, $from, $to);
    }

    public function templates(DateTimeInterface $from, DateTimeInterface $to, array $templateIds, array $metrics = [], ?TemplateProduct $product = null, bool $inAccountTimeZone = false, ?string $after = null): Page
    {
        AnalyticsRules::templates($templateIds);

        return $this->page($this->within(TemplateDataPoint::class, $from, $to), static fn (TemplateDataPoint $point): bool => in_array($point->id, $templateIds, true));
    }

    public function templateGroups(DateTimeInterface $from, DateTimeInterface $to, array $groupIds, array $metrics = [], bool $inAccountTimeZone = false, ?string $after = null): Page
    {
        AnalyticsRules::templateGroups($groupIds, $metrics);

        return $this->page($this->within(TemplateDataPoint::class, $from, $to), static fn (TemplateDataPoint $point): bool => in_array($point->id, $groupIds, true));
    }

    public function groups(DateTimeInterface $from, DateTimeInterface $to, Group|string $group, array $metrics, ?string $after = null): Page
    {
        AnalyticsRules::groups($metrics);
        $id = ($group instanceof Group ? $group : Group::id($group))->id;

        return $this->page($this->within(GroupDataPoint::class, $from, $to), static fn (GroupDataPoint $point): bool => $point->groupId === $id);
    }

    public function confirmTemplateAnalytics(): void
    {
        $this->templateAnalyticsConfirmed = true;
    }

    public function templateAnalyticsConfirmed(): bool
    {
        return $this->templateAnalyticsConfirmed;
    }

    /**
     * @template T of MessagingDataPoint|PricingDataPoint|CallDataPoint|TemplateDataPoint|GroupDataPoint
     *
     * @param  class-string<T>  $class
     * @return list<T>
     */
    private function within(string $class, DateTimeInterface $from, DateTimeInterface $to): array
    {
        AnalyticsRules::range($from, $to);

        return array_values(array_filter(
            $this->points,
            static fn (object $point): bool => $point instanceof $class && $point->start instanceof DateTimeImmutable && $point->start >= $from && $point->start < $to,
        ));
    }

    /**
     * @template T
     *
     * @param  list<T>  $points
     * @param  callable(T): bool  $keep
     * @return Page<T>
     */
    private function page(array $points, callable $keep): Page
    {
        return new Page(array_values(array_filter($points, $keep)), null, null, false);
    }
}

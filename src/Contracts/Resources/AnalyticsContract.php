<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use DateTimeInterface;
use KeruStudio\WhatsAppCloudApi\Analytics\CallDimension;
use KeruStudio\WhatsAppCloudApi\Analytics\CallMetric;
use KeruStudio\WhatsAppCloudApi\Analytics\Granularity;
use KeruStudio\WhatsAppCloudApi\Analytics\GroupMetric;
use KeruStudio\WhatsAppCloudApi\Analytics\MessageKind;
use KeruStudio\WhatsAppCloudApi\Analytics\PricingCategory;
use KeruStudio\WhatsAppCloudApi\Analytics\PricingDimension;
use KeruStudio\WhatsAppCloudApi\Analytics\PricingMetric;
use KeruStudio\WhatsAppCloudApi\Analytics\PricingType;
use KeruStudio\WhatsAppCloudApi\Analytics\TemplateMetric;
use KeruStudio\WhatsAppCloudApi\Analytics\TemplateProduct;
use KeruStudio\WhatsAppCloudApi\Calling\CallDirection;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\CallDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\GroupDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\MessagingDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\PricingDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\TemplateDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Page;

interface AnalyticsContract
{
    /**
     * @param  list<string>  $phoneNumbers
     * @param  list<string>  $countries
     * @param  list<MessageKind>  $kinds
     * @return list<MessagingDataPoint>
     */
    public function messages(DateTimeInterface $from, DateTimeInterface $to, Granularity $granularity, array $phoneNumbers = [], array $countries = [], array $kinds = []): array;

    /**
     * @param  list<PricingDimension>  $dimensions
     * @param  list<PricingMetric>  $metrics
     * @param  list<PricingCategory>  $categories
     * @param  list<PricingType>  $types
     * @param  list<string>  $phoneNumbers
     * @param  list<string>  $countries
     * @return list<PricingDataPoint>
     */
    public function pricing(DateTimeInterface $from, DateTimeInterface $to, Granularity $granularity, array $dimensions = [], array $metrics = [], array $categories = [], array $types = [], array $phoneNumbers = [], array $countries = []): array;

    /**
     * @param  list<CallDimension>  $dimensions
     * @param  list<CallMetric>  $metrics
     * @param  list<CallDirection>  $directions
     * @param  list<string>  $phoneNumbers
     * @param  list<string>  $countries
     * @return list<CallDataPoint>
     */
    public function calls(DateTimeInterface $from, DateTimeInterface $to, Granularity $granularity, array $dimensions = [], array $metrics = [], array $directions = [], array $phoneNumbers = [], array $countries = []): array;

    /**
     * @param  list<string>  $templateIds
     * @param  list<TemplateMetric>  $metrics
     * @return Page<TemplateDataPoint>
     */
    public function templates(DateTimeInterface $from, DateTimeInterface $to, array $templateIds, array $metrics = [], ?TemplateProduct $product = null, bool $inAccountTimeZone = false, ?string $after = null): Page;

    /**
     * @param  list<string>  $groupIds
     * @param  list<TemplateMetric>  $metrics
     * @return Page<TemplateDataPoint>
     */
    public function templateGroups(DateTimeInterface $from, DateTimeInterface $to, array $groupIds, array $metrics = [], bool $inAccountTimeZone = false, ?string $after = null): Page;

    /**
     * @param  list<GroupMetric>  $metrics
     * @return Page<GroupDataPoint>
     */
    public function groups(DateTimeInterface $from, DateTimeInterface $to, Group|string $group, array $metrics, ?string $after = null): Page;

    public function confirmTemplateAnalytics(): void;
}

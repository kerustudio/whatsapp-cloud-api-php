<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use BackedEnum;
use DateTimeInterface;
use KeruStudio\WhatsAppCloudApi\Analytics\AnalyticsRules;
use KeruStudio\WhatsAppCloudApi\Analytics\Granularity;
use KeruStudio\WhatsAppCloudApi\Analytics\TemplateProduct;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\AnalyticsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\CallDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\DataPoints;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\GroupDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\MessagingDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\PricingDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\TemplateDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The WhatsApp Business Account's messaging, pricing, call, template and group analytics.
 * Figures are approximate and may differ from invoices. Messaging and pricing analytics look
 * back up to a year, and template and group analytics up to 90 days. Only phone numbers and
 * templates in the account at the time of the request are counted.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/analytics
 */
final readonly class Analytics implements AnalyticsContract
{
    private const DAILY = 'DAILY';

    public function __construct(
        private TransporterContract $transporter,
        private string $businessAccountId,
    ) {}

    public function messages(DateTimeInterface $from, DateTimeInterface $to, Granularity $granularity, array $phoneNumbers = [], array $countries = [], array $kinds = []): array
    {
        $analytics = $this->field('analytics', $from, $to, $granularity->value, [
            'phone_numbers' => $phoneNumbers,
            'country_codes' => $countries,
            'product_types' => $kinds,
        ]);

        return array_map(MessagingDataPoint::from(...), DataPoints::in($analytics));
    }

    public function pricing(DateTimeInterface $from, DateTimeInterface $to, Granularity $granularity, array $dimensions = [], array $metrics = [], array $categories = [], array $types = [], array $phoneNumbers = [], array $countries = []): array
    {
        $analytics = $this->field('pricing_analytics', $from, $to, $granularity->periodic(), [
            'phone_numbers' => $phoneNumbers,
            'country_codes' => $countries,
            'metric_types' => $metrics,
            'pricing_types' => $types,
            'pricing_categories' => $categories,
            'dimensions' => $dimensions,
        ]);

        return array_map(PricingDataPoint::from(...), DataPoints::in($analytics));
    }

    public function calls(DateTimeInterface $from, DateTimeInterface $to, Granularity $granularity, array $dimensions = [], array $metrics = [], array $directions = [], array $phoneNumbers = [], array $countries = []): array
    {
        $analytics = $this->field('call_analytics', $from, $to, $granularity->periodic(), [
            'phone_numbers' => $phoneNumbers,
            'country_codes' => $countries,
            'directions' => $directions,
            'dimensions' => $dimensions,
            'metric_types' => $metrics,
        ]);

        return array_map(CallDataPoint::from(...), DataPoints::in($analytics));
    }

    public function templates(DateTimeInterface $from, DateTimeInterface $to, array $templateIds, array $metrics = [], ?TemplateProduct $product = null, bool $inAccountTimeZone = false, ?string $after = null): Page
    {
        AnalyticsRules::templates($templateIds);

        return $this->edge('template_analytics', $from, $to, $inAccountTimeZone, $after, TemplateDataPoint::from(...), [
            'template_ids' => $this->list($templateIds),
            'metric_types' => implode(',', $this->values($metrics)),
            'product_type' => $product?->value,
        ]);
    }

    public function templateGroups(DateTimeInterface $from, DateTimeInterface $to, array $groupIds, array $metrics = [], bool $inAccountTimeZone = false, ?string $after = null): Page
    {
        AnalyticsRules::templateGroups($groupIds, $metrics);

        return $this->edge('template_group_analytics', $from, $to, $inAccountTimeZone, $after, TemplateDataPoint::from(...), [
            'template_group_ids' => $this->list($groupIds),
            'metric_types' => implode(',', $this->values($metrics)),
        ]);
    }

    public function groups(DateTimeInterface $from, DateTimeInterface $to, Group|string $group, array $metrics, ?string $after = null): Page
    {
        AnalyticsRules::groups($metrics);

        return $this->edge('group_analytics', $from, $to, false, $after, GroupDataPoint::from(...), [
            'group_ids' => $this->list([($group instanceof Group ? $group : Group::id($group))->id]),
            'metric_types' => $this->list($this->values($metrics)),
        ]);
    }

    /**
     * Turns on template and template group analytics for the account, which Meta requires
     * before reporting them. They can't be turned off again. Meta also adds link tracking to
     * URL buttons and anonymizes chat data to improve its services.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/analytics#confirming-template-analytics
     */
    public function confirmTemplateAnalytics(): void
    {
        $this->transporter->request(Payload::post($this->businessAccountId, query: ['is_enabled_for_insights' => 'true']));
    }

    /**
     * Reads an analytics field of the account, filtered by Meta's field modifiers, such as
     * `analytics.start(1543543200).end(1544148000).granularity(DAY)`.
     *
     * @param  array<string, list<string|BackedEnum>>  $filters
     * @return array<string, mixed>
     */
    private function field(string $field, DateTimeInterface $from, DateTimeInterface $to, string $granularity, array $filters): array
    {
        AnalyticsRules::range($from, $to);

        $modifiers = "{$field}.start({$from->getTimestamp()}).end({$to->getTimestamp()}).granularity({$granularity})";

        foreach ($filters as $name => $values) {
            if ($values !== []) {
                $modifiers .= ".{$name}(".$this->list($this->values($values)).')';
            }
        }

        $response = $this->transporter->request(Payload::get($this->businessAccountId, ['fields' => $modifiers]));

        return Data::object($response, $field);
    }

    /**
     * Reads one daily analytics edge of the account, a page at a time.
     *
     * @template T
     *
     * @param  callable(array<string, mixed>): T  $read
     * @param  array<string, string|null>  $filters
     * @return Page<T>
     */
    private function edge(string $edge, DateTimeInterface $from, DateTimeInterface $to, bool $inAccountTimeZone, ?string $after, callable $read, array $filters): Page
    {
        AnalyticsRules::range($from, $to);

        $query = array_filter([
            'start' => $inAccountTimeZone ? $from->format('Y-m-d') : $from->getTimestamp(),
            'end' => $inAccountTimeZone ? $to->format('Y-m-d') : $to->getTimestamp(),
            'granularity' => self::DAILY,
            'use_waba_timezone' => $inAccountTimeZone ? 'true' : null,
            'after' => $after,
            ...$filters,
        ], static fn (int|string|null $value): bool => $value !== null && $value !== '');

        $response = $this->transporter->request(Payload::get("{$this->businessAccountId}/{$edge}", $query));

        return Page::from($response, DataPoints::in($response), $read);
    }

    /**
     * @param  list<int|string>  $values
     */
    private function list(array $values): string
    {
        return json_encode($values, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  list<string|BackedEnum>  $values
     * @return list<int|string>
     */
    private function values(array $values): array
    {
        return array_map(static fn (string|BackedEnum $value): int|string => $value instanceof BackedEnum ? $value->value : $value, $values);
    }
}

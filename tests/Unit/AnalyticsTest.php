<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Analytics\CallDimension;
use KeruStudio\WhatsAppCloudApi\Analytics\CallMetric;
use KeruStudio\WhatsAppCloudApi\Analytics\Granularity;
use KeruStudio\WhatsAppCloudApi\Analytics\GroupMetric;
use KeruStudio\WhatsAppCloudApi\Analytics\MessageKind;
use KeruStudio\WhatsAppCloudApi\Analytics\PricingCategory;
use KeruStudio\WhatsAppCloudApi\Analytics\PricingDimension;
use KeruStudio\WhatsAppCloudApi\Analytics\PricingType;
use KeruStudio\WhatsAppCloudApi\Analytics\TemplateMetric;
use KeruStudio\WhatsAppCloudApi\Analytics\TemplateProduct;
use KeruStudio\WhatsAppCloudApi\Calling\CallDirection;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\GroupDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\MessagingDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\TemplateDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;
use KeruStudio\WhatsAppCloudApi\WhatsApp;

/**
 * @return array<string, string>
 */
function analyticsQuery(Graph $graph, int $index = 0): array
{
    parse_str($graph->request($index)->getUri()->getQuery(), $query);

    /** @var array<string, string> $query */
    return $query;
}

function unixTime(int $timestamp): DateTimeImmutable
{
    return new DateTimeImmutable("@{$timestamp}");
}

it('reads messaging analytics as Meta\'s sample asks for them', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['analytics' => [
        'phone_numbers' => ['16505550111'],
        'country_codes' => ['US', 'BR'],
        'granularity' => 'DAY',
        'data_points' => [
            ['start' => 1543543200, 'end' => 1543629600, 'sent' => 196093, 'delivered' => 179715],
            ['start' => 1543629600, 'end' => 1543716000, 'sent' => 147649, 'delivered' => 139032],
        ],
    ], 'id' => '102290129340398'])]);

    $points = $client->analytics()->messages(unixTime(1543543200), unixTime(1544148000), Granularity::Day);

    expect($graph->request()->getUri()->getPath())->toEndWith('/102290129340398')
        ->and(analyticsQuery($graph))->toBe(['fields' => 'analytics.start(1543543200).end(1544148000).granularity(DAY)'])
        ->and($points)->toHaveCount(2)
        ->and($points[0]->sent)->toBe(196093)
        ->and($points[0]->delivered)->toBe(179715)
        ->and($points[1]->start?->getTimestamp())->toBe(1543629600)
        ->and($points[1]->end?->getTimestamp())->toBe(1543716000);
});

it('filters messaging analytics by phone number, country and kind of message', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['analytics' => ['data_points' => []]])]);

    $client->analytics()->messages(unixTime(1543543200), unixTime(1544148000), Granularity::Month, ['16505550111'], ['US'], [MessageKind::Template, MessageKind::Incoming]);

    expect(analyticsQuery($graph)['fields'])->toBe('analytics.start(1543543200).end(1544148000).granularity(MONTH).phone_numbers(["16505550111"]).country_codes(["US"]).product_types([0,100])');
});

it('reads pricing analytics with volume tiers, as Meta\'s sample does', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['pricing_analytics' => ['data' => [['data_points' => [
        ['start' => 1749193200, 'end' => 1749279600, 'country' => 'IN', 'pricing_type' => 'FREE_CUSTOMER_SERVICE', 'pricing_category' => 'SERVICE', 'volume' => 2, 'cost' => 0],
        ['start' => 1749106800, 'end' => 1749193200, 'country' => 'IN', 'tier' => '0:750000', 'pricing_type' => 'REGULAR', 'pricing_category' => 'AUTHENTICATION_INTERNATIONAL', 'volume' => 2, 'cost' => 4.6],
        ['start' => 1748934000, 'end' => 1749020400, 'country' => 'US', 'tier' => '0:MAX', 'pricing_type' => 'REGULAR', 'pricing_category' => 'MARKETING', 'volume' => 1, 'cost' => 10],
    ]]]]])]);

    [$free, $tiered, $marketing] = $client->analytics()->pricing(
        unixTime(1748761200),
        unixTime(1749687703),
        Granularity::Day,
        dimensions: [PricingDimension::PricingCategory, PricingDimension::PricingType, PricingDimension::Tier, PricingDimension::Country],
        countries: ['US', 'IN'],
    );

    expect(analyticsQuery($graph)['fields'])->toBe('pricing_analytics.start(1748761200).end(1749687703).granularity(DAILY).country_codes(["US","IN"]).dimensions(["PRICING_CATEGORY","PRICING_TYPE","TIER","COUNTRY"])')
        ->and($free->type())->toBe(PricingType::FreeCustomerService)
        ->and($free->category())->toBe(PricingCategory::Service)
        ->and($free->cost)->toBe(0.0)
        ->and($free->tier)->toBeNull()
        ->and($free->tierLimit())->toBeNull()
        ->and($tiered->category())->toBe(PricingCategory::AuthenticationInternational)
        ->and($tiered->country)->toBe('IN')
        ->and($tiered->volume)->toBe(2)
        ->and($tiered->cost)->toBe(4.6)
        ->and($tiered->tierLimit())->toBe(750000)
        ->and($marketing->tier)->toBe('0:MAX')
        ->and($marketing->tierLimit())->toBeNull();
});

it('reads call analytics as Meta\'s sample asks for them', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['call_analytics' => [
        'granularity' => 'DAILY',
        'directions' => 'USER_INITIATED',
        'data_points' => [['start' => 1765958400, 'end' => 1766044800, 'cost' => 0.47795, 'count' => 35, 'average_duration' => 106]],
    ]])]);

    $point = $client->analytics()->calls(unixTime(1759302000), unixTime(1767168000), Granularity::Day, directions: [CallDirection::UserInitiated])[0];

    expect(analyticsQuery($graph)['fields'])->toBe('call_analytics.start(1759302000).end(1767168000).granularity(DAILY).directions(["USER_INITIATED"])')
        ->and($point->count)->toBe(35)
        ->and($point->cost)->toBe(0.47795)
        ->and($point->averageDuration)->toBe(106)
        ->and($point->direction())->toBeNull();
});

it('breaks call analytics down by direction', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['call_analytics' => ['data_points' => [
        ['start' => 1765958400, 'end' => 1766044800, 'count' => 3, 'direction' => 'BUSINESS_INITIATED', 'phone_number' => '15550783881'],
    ]]])]);

    $point = $client->analytics()->calls(unixTime(1759302000), unixTime(1767168000), Granularity::Month, [CallDimension::Direction, CallDimension::Phone], [CallMetric::Count])[0];

    expect(analyticsQuery($graph)['fields'])->toBe('call_analytics.start(1759302000).end(1767168000).granularity(MONTHLY).dimensions(["direction","phone"]).metric_types(["COUNT"])')
        ->and($point->direction())->toBe(CallDirection::BusinessInitiated)
        ->and($point->phoneNumber)->toBe('15550783881');
});

it('reads template analytics with clicks and costs, as Meta\'s sample does', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'data' => [['granularity' => 'DAILY', 'product_type' => 'cloud_api', 'data_points' => [
            [
                'template_id' => '2632273056924580',
                'start' => 1718064000,
                'end' => 1718150400,
                'sent' => 1,
                'delivered' => 1,
                'read' => 1,
                'clicked' => [
                    ['type' => 'quick_reply_button', 'button_content' => 'Contact Support', 'count' => 108],
                    ['type' => 'unique_url_button', 'button_content' => 'Tell me more', 'count' => 16],
                ],
                'cost' => [
                    ['type' => 'amount_spent', 'value' => 0.03],
                    ['type' => 'cost_per_delivered', 'value' => 0.03],
                    ['type' => 'cost_per_url_button_click', 'value' => 0.03],
                ],
                'website_purchases' => 2,
            ],
        ]]],
        'paging' => ['cursors' => ['before' => 'MAZDZD', 'after' => 'MjQZD']],
    ])]);

    $page = $client->analytics()->templates(unixTime(1718064000), unixTime(1718122745), ['1421988012088524', '2632273056924580'], [TemplateMetric::Cost, TemplateMetric::Clicked, TemplateMetric::Delivered, TemplateMetric::Read, TemplateMetric::Sent]);
    $point = $page->items[0];

    expect($graph->request()->getUri()->getPath())->toEndWith('/102290129340398/template_analytics')
        ->and(analyticsQuery($graph))->toBe([
            'start' => '1718064000',
            'end' => '1718122745',
            'granularity' => 'DAILY',
            'template_ids' => '["1421988012088524","2632273056924580"]',
            'metric_types' => 'COST,CLICKED,DELIVERED,READ,SENT',
        ])
        ->and($point->id)->toBe('2632273056924580')
        ->and($point->sent)->toBe(1)
        ->and($point->clicks)->toHaveCount(2)
        ->and($point->clicks[0]->buttonContent)->toBe('Contact Support')
        ->and($point->clicks[0]->count)->toBe(108)
        ->and($point->clicks[1]->isUnique())->toBeTrue()
        ->and($point->amountSpent)->toBe(0.03)
        ->and($point->costPerDelivered)->toBe(0.03)
        ->and($point->costPerUrlButtonClick)->toBe(0.03)
        ->and($point->conversions)->toBe(['website_purchases' => 2])
        ->and($page->after)->toBe('MjQZD');
});

it('reads template analytics in the account\'s time zone and for the Marketing Messages API', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['data' => []])]);

    $client->analytics()->templates(new DateTimeImmutable('2025-02-01'), new DateTimeImmutable('2025-02-14'), ['1421988012088524'], product: TemplateProduct::MarketingMessages, inAccountTimeZone: true, after: 'MjQZD');

    expect(analyticsQuery($graph))->toBe([
        'start' => '2025-02-01',
        'end' => '2025-02-14',
        'granularity' => 'DAILY',
        'use_waba_timezone' => 'true',
        'after' => 'MjQZD',
        'template_ids' => '["1421988012088524"]',
        'product_type' => 'MARKETING_MESSAGES_LITE_API',
    ]);
});

it('reads template group analytics as Meta\'s sample asks for them', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['data' => [['granularity' => 'DAILY', 'data_points' => [
        ['template_group_id' => '1044106240855852', 'start' => 1739491200, 'end' => 1739577600, 'sent' => 1460, 'delivered' => 1460, 'read' => 1399],
    ]]]])]);

    $point = $client->analytics()->templateGroups(unixTime(1738465116), unixTime(1739559516), ['1044106240855852'], [TemplateMetric::Sent, TemplateMetric::Delivered, TemplateMetric::Read])->items[0];

    expect($graph->request()->getUri()->getPath())->toEndWith('/102290129340398/template_group_analytics')
        ->and(analyticsQuery($graph)['template_group_ids'])->toBe('["1044106240855852"]')
        ->and(analyticsQuery($graph)['metric_types'])->toBe('SENT,DELIVERED,READ')
        ->and($point->id)->toBe('1044106240855852')
        ->and($point->read)->toBe(1399)
        ->and($point->conversions)->toBe([]);
});

it('reads group analytics as Meta\'s sample asks for them', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['data' => [['granularity' => 'DAILY', 'data_points' => [
        ['group_id' => 'Y2FwaV9ncm91cDoxNzA1NTU1MDEzOToxMjAzNjM0MDQ2OTQyMzM4MjAZD', 'start' => 1685548801, 'end' => 1685635200, 'sent' => 100, 'delivered' => 250, 'read' => 200, 'joined' => 3, 'left' => 1],
    ]]]])]);

    $point = $client->analytics()->groups(unixTime(1764662400), unixTime(1764921600), 'Y2FwaV9ncm91cDoxNzA1NTU1MDEzOToxMjAzNjM0MDQ2OTQyMzM4MjAZD', GroupMetric::cases())->items[0];

    expect($graph->request()->getUri()->getPath())->toEndWith('/102290129340398/group_analytics')
        ->and(analyticsQuery($graph))->toBe([
            'start' => '1764662400',
            'end' => '1764921600',
            'granularity' => 'DAILY',
            'group_ids' => '["Y2FwaV9ncm91cDoxNzA1NTU1MDEzOToxMjAzNjM0MDQ2OTQyMzM4MjAZD"]',
            'metric_types' => '["SENT","DELIVERED","READ","PARTICIPANTS_JOINED","PARTICIPANTS_LEFT"]',
        ])
        ->and($point->sent)->toBe(100)
        ->and($point->joined)->toBe(3)
        ->and($point->left)->toBe(1);
});

it('confirms template analytics for the account', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['id' => '102290129340398'])]);

    $client->analytics()->confirmTemplateAnalytics();

    expect($graph->request()->getMethod())->toBe('POST')
        ->and($graph->request()->getUri()->getPath())->toEndWith('/102290129340398')
        ->and(analyticsQuery($graph))->toBe(['is_enabled_for_insights' => 'true']);
});

it('refuses analytics requests Meta would reject', function (Closure $request, string $message): void {
    [$client] = fakeGraph([]);

    expect(fn () => $request($client->analytics()))->toThrow(InvalidRequest::class, $message);
})->with([
    'a range that ends before it starts' => [fn ($analytics) => $analytics->messages(unixTime(1544148000), unixTime(1543543200), Granularity::Day), 'must end after it starts'],
    'an empty range' => [fn ($analytics) => $analytics->pricing(unixTime(1543543200), unixTime(1543543200), Granularity::Day), 'must end after it starts'],
    'no templates' => [fn ($analytics) => $analytics->templates(unixTime(1), unixTime(2), []), 'template IDs'],
    'more than 10 templates' => [fn ($analytics) => $analytics->templates(unixTime(1), unixTime(2), array_map(strval(...), range(1, 11))), 'template IDs'],
    'more than 10 template groups' => [fn ($analytics) => $analytics->templateGroups(unixTime(1), unixTime(2), array_map(strval(...), range(1, 11))), 'template group IDs'],
    'conversions for template groups' => [fn ($analytics) => $analytics->templateGroups(unixTime(1), unixTime(2), ['1'], [TemplateMetric::WebsitePurchases]), 'WEBSITE_PURCHASES'],
    'group analytics without metrics' => [fn ($analytics) => $analytics->groups(unixTime(1), unixTime(2), 'group', []), 'group metrics'],
]);

it('needs the business account ID for analytics', function (): void {
    WhatsApp::client('token', '106540352242922')->analytics();
})->throws(InvalidConfiguration::class);

it('fakes analytics with the data points added, by range and ID', function (): void {
    $fake = new ClientFake;
    $fake->analytics()->add(
        new MessagingDataPoint(unixTime(100), unixTime(200), 5, 4),
        new MessagingDataPoint(unixTime(300), unixTime(400), 7, 7),
        new TemplateDataPoint('1', unixTime(100), unixTime(200), 3, 3, 1, [], null, null, null, []),
        new TemplateDataPoint('2', unixTime(100), unixTime(200), 9, 9, 9, [], null, null, null, []),
        new GroupDataPoint('group', unixTime(100), unixTime(200), 1, 2, 2, 0, 0),
    );

    $fake->analytics()->confirmTemplateAnalytics();

    expect($fake->analytics()->messages(unixTime(100), unixTime(300), Granularity::Day))->toHaveCount(1)
        ->and($fake->analytics()->templates(unixTime(0), unixTime(1000), ['2'])->items[0]->sent)->toBe(9)
        ->and($fake->analytics()->groups(unixTime(0), unixTime(1000), Group::id('group'), [GroupMetric::Sent])->items)->toHaveCount(1)
        ->and($fake->analytics()->pricing(unixTime(0), unixTime(1000), Granularity::Day))->toBe([])
        ->and($fake->analytics()->templateAnalyticsConfirmed())->toBeTrue()
        ->and(fn (): Page => $fake->analytics()->templates(unixTime(0), unixTime(1000), []))->toThrow(InvalidRequest::class);
});

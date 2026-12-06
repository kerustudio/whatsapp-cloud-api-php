<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Analytics\PricingCategory;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\CreativeFeature;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\CreativeFeatures;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\MaxPrice;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\ProductPolicy;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\ReachWindow;
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\TemplateDataPoint;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\MarketingSettings;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\ReachEstimate;
use KeruStudio\WhatsAppCloudApi\Responses\MarketingMessages\ReachEstimatePoint;
use KeruStudio\WhatsAppCloudApi\Responses\Messages\SendResponse;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Body;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateUpdate;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;
use KeruStudio\WhatsAppCloudApi\Testing\FakeErrors;
use KeruStudio\WhatsAppCloudApi\Webhooks\Marketing\LandingPageView;
use KeruStudio\WhatsAppCloudApi\Webhooks\Marketing\LinkClick;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\Pricing;
use KeruStudio\WhatsAppCloudApi\Webhooks\Webhook;
use KeruStudio\WhatsAppCloudApi\WhatsApp;

it('sends a marketing template with the Marketing Messages API options', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'messaging_product' => 'whatsapp',
        'contacts' => [['input' => '+16505551234', 'wa_id' => '16505551234']],
        'messages' => [['id' => 'wamid.HBgLMTY0NjcwNDM1OTUVAgARGBI1RjQyNUE3NEYxMzAzMzQ5MkEA']],
    ])]);

    $sent = $client->marketingMessages()->send(
        Template::to('+16505551234')->name('seasonal_sale_promo', 'en'),
        policy: ProductPolicy::Strict,
        activitySharing: false,
        bidMultiplier: 1.5,
    );

    expect((string) $graph->request()->getUri())->toBe('https://graph.facebook.com/v27.0/106540352242922/marketing_messages')
        ->and($graph->body())->toMatchArray([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => '16505551234',
            'type' => 'template',
            'template' => ['name' => 'seasonal_sale_promo', 'language' => ['code' => 'en']],
            'product_policy' => 'STRICT',
            'message_activity_sharing' => false,
            'bid_spec' => ['per_message_bid_multiplier' => 1.5],
        ])
        ->and($sent->messageId)->toBe('wamid.HBgLMTY0NjcwNDM1OTUVAgARGBI1RjQyNUE3NEYxMzAzMzQ5MkEA')
        ->and($sent->waId)->toBe('16505551234');
});

it('leaves the options to Meta\'s defaults when none are given', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['messages' => [['id' => 'wamid.A']]])]);

    $client->marketingMessages()->send(Template::to('US.13491208655302741918')->name('weekend_offer', 'en_US'));

    expect($graph->body())->toHaveKey('recipient', 'US.13491208655302741918')
        ->and($graph->body())->not->toHaveKeys(['product_policy', 'message_activity_sharing', 'bid_spec']);
});

it('refuses bid multipliers Meta would reject', function (Closure $send, string $message): void {
    [$client] = fakeGraph([]);

    expect(fn () => $send($client->marketingMessages()))->toThrow(InvalidRequest::class, $message);
})->with([
    'zero' => [fn ($marketing) => $marketing->send(Template::to('+16505551234')->name('sale', 'en'), bidMultiplier: 0.0), 'above 0'],
    'to a BSUID' => [fn ($marketing) => $marketing->send(Template::to('US.13491208655302741918')->name('sale', 'en'), bidMultiplier: 1.2), 'BSUID'],
]);

it('reads and changes the account\'s marketing settings', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson([
            'marketing_messages_onboarding_status' => 'ONBOARDED',
            'disable_marketing_messages_on_cloud_api' => true,
            'degrees_of_freedom_spec' => ['data' => [['creative_features_spec' => [[
                'image_touchups' => 'OPT_IN',
                'add_text_overlay' => 'OPT_OUT',
                'text_formatting_optimization' => 'OPT_IN',
            ]]]]],
            'id' => '102290129340398',
        ]),
        graphJson(['id' => '102290129340398']),
        graphJson(['id' => '102290129340398']),
        graphJson(['id' => '102290129340398']),
    ]);

    $settings = $client->marketingMessages()->settings();
    $client->marketingMessages()->disableOnCloudApi();
    $client->marketingMessages()->enableOnCloudApi();
    $client->marketingMessages()->updateCreativeFeatures(CreativeFeatures::make()->optIn(CreativeFeature::ImageTouchups)->optOut(CreativeFeature::TextFormatting));

    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398')
        ->and($query['fields'])->toBe('marketing_messages_onboarding_status,disable_marketing_messages_on_cloud_api,degrees_of_freedom_spec')
        ->and($settings->isOnboarded())->toBeTrue()
        ->and($settings->disabledOnCloudApi)->toBeTrue()
        ->and($settings->creativeFeatures->isOptedIn(CreativeFeature::ImageTouchups))->toBeTrue()
        ->and($settings->creativeFeatures->isOptedIn(CreativeFeature::TextOverlay))->toBeFalse()
        ->and($settings->creativeFeatures->isOptedIn(CreativeFeature::ProductExtensions))->toBeNull()
        ->and($graph->body(1))->toBe(['disable_marketing_messages_on_cloud_api' => true])
        ->and($graph->body(2))->toBe(['disable_marketing_messages_on_cloud_api' => false])
        ->and($graph->body(3))->toBe(['degrees_of_freedom_spec' => ['creative_features_spec' => [
            'image_touchups' => ['enroll_status' => 'OPT_IN'],
            'text_formatting_optimization' => ['enroll_status' => 'OPT_OUT'],
        ]]]);
});

it('estimates reach and reads Meta\'s sample', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['waba_currency' => 'USD', 'estimates' => [
        ['bid_amount' => 400, 'users' => 1000, 'deliveries_lower_bound' => 500, 'deliveries_upper_bound' => 570, 'cost_lower_bound' => 389.74, 'cost_upper_bound' => 390.74],
        ['bid_amount' => 520, 'users' => 1000, 'deliveries_lower_bound' => 600, 'deliveries_upper_bound' => 650, 'cost_lower_bound' => 400.74, 'cost_upper_bound' => 510.74],
    ]])]);

    $estimate = $client->marketingMessages()->estimateReach(['IN'], ReachWindow::Week);

    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398/reachestimate')
        ->and($query)->toBe(['targeting_spec' => '{"geo_locations":{"countries":["IN"]}}', 'date_interval' => 'L7D'])
        ->and($estimate->currency)->toBe('USD')
        ->and($estimate->estimates)->toHaveCount(2)
        ->and($estimate->estimates[1]->maxPrice)->toBe(520)
        ->and($estimate->estimates[1]->deliveriesUpperBound)->toBe(650)
        ->and($estimate->estimates[0]->costLowerBound)->toBe(389.74);
});

it('refuses reach estimates without valid countries', function (array $countries): void {
    [$client] = fakeGraph([]);

    $client->marketingMessages()->estimateReach($countries);
})->with([
    'none' => [[]],
    'a lowercase code' => [['in']],
    'a country name' => [['India']],
])->throws(InvalidRequest::class);

it('sends but needs the business account ID for account settings', function (): void {
    $marketing = WhatsApp::client('token', '106540352242922')->marketingMessages();

    expect(fn (): MarketingSettings => $marketing->settings())->toThrow(InvalidConfiguration::class, 'Marketing message settings');
});

it('creates marketing templates with creative features and a max price as Meta\'s samples do', function (): void {
    $template = TemplateDefinition::marketing('seasonal_sale_promo', 'en')
        ->body(Body::text('Shop our seasonal sale! Up to 50% off selected items.'))
        ->creativeFeatures(CreativeFeatures::make()->optOut(CreativeFeature::ImageBrightnessAndContrast, CreativeFeature::ProductExtensions)->optIn(CreativeFeature::PromotionTag))
        ->maxPrice(MaxPrice::perThousandDeliveries(87000)->withCountryMultipliers(['IN' => 1.2, 'MX' => 0.8]));

    expect($template->toArray())->toMatchArray([
        'degrees_of_freedom_spec' => ['creative_features_spec' => [
            'image_brightness_and_contrast' => ['enroll_status' => 'OPT_OUT'],
            'product_extensions' => ['enroll_status' => 'OPT_OUT'],
            'auto_promotion_tag' => ['enroll_status' => 'OPT_IN'],
        ]],
        'optimization_spec' => [
            'bid_amount' => 87000,
            'bid_strategy' => 'LOWEST_COST_WITH_BID_CAP',
            'bid_country_multiplier_overrides' => ['IN' => 1.2, 'MX' => 0.8],
        ],
    ]);
});

it('changes or removes a template\'s max price as Meta documents', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true]), graphJson(['success' => true]), graphJson(['success' => true])]);

    $client->templates()->update('1733678867511493', TemplateUpdate::make()->maxPrice(MaxPrice::perThousandDeliveries(5000)));
    $client->templates()->update('1733678867511493', TemplateUpdate::make()->maxPrice(MaxPrice::perThousandDeliveries(5000)->withoutCountryMultipliers()));
    $client->templates()->update('1733678867511493', TemplateUpdate::make()->rateCardPricing());

    expect($graph->body())->toBe(['optimization_spec' => ['bid_amount' => 5000, 'bid_strategy' => 'LOWEST_COST_WITH_BID_CAP']])
        ->and((string) $graph->request(1)->getBody())->toContain('"bid_country_multiplier_overrides":{}')
        ->and($graph->body(2))->toBe(['optimization_spec' => ['bid_amount' => null, 'bid_strategy' => null]]);
});

it('reads a template\'s optimizations from Meta\'s samples', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'degrees_of_freedom_spec' => ['creative_features_spec' => [
            ['key' => 'IMAGE_TOUCHUPS', 'value' => ['enroll_status' => 'OPT_OUT']],
            ['key' => 'PRODUCT_EXTENSIONS', 'value' => ['enroll_status' => 'OPT_IN']],
        ]],
        'optimization_spec' => [
            'bid_strategy' => 'LOWEST_COST_WITH_BID_CAP',
            'bid_amount' => 87000,
            'bid_country_multiplier_overrides' => [['key' => 'IN', 'value' => 1.2], ['key' => 'BR', 'value' => 1.5]],
        ],
        'id' => '1733678867511493',
    ])]);

    $optimization = $client->templates()->optimization('1733678867511493');

    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect($query['fields'])->toBe('degrees_of_freedom_spec,optimization_spec')
        ->and($optimization->creativeFeatures->isOptedIn(CreativeFeature::ImageTouchups))->toBeFalse()
        ->and($optimization->creativeFeatures->isOptedIn(CreativeFeature::ProductExtensions))->toBeTrue()
        ->and($optimization->maxPrice?->perThousandDeliveries)->toBe(87000)
        ->and($optimization->maxPrice?->countryMultipliers)->toBe(['IN' => 1.2, 'BR' => 1.5]);
});

it('reads a template without a max price', function (): void {
    [$client] = fakeGraph([graphJson(['id' => '1733678867511493'])]);

    expect($client->templates()->optimization('1733678867511493')->maxPrice)->toBeNull();
});

it('refuses max prices and creative features Meta would reject', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidRequest::class, $message);
})->with([
    'a zero price' => [fn (): MaxPrice => MaxPrice::perThousandDeliveries(0), 'max price'],
    'a multiplier over 10' => [fn (): MaxPrice => MaxPrice::perThousandDeliveries(1000)->withCountryMultipliers(['IN' => 10.5]), 'at most 10'],
    'a zero multiplier' => [fn (): MaxPrice => MaxPrice::perThousandDeliveries(1000)->withCountryMultipliers(['IN' => 0]), 'above 0'],
    'a country name' => [fn (): MaxPrice => MaxPrice::perThousandDeliveries(1000)->withCountryMultipliers(['India' => 1.2]), 'ISO 3166-1'],
    'more than 240 countries' => [fn (): MaxPrice => MaxPrice::perThousandDeliveries(1000)->withCountryMultipliers(array_fill_keys(array_map(fn (int $i): string => 'A'.$i, range(1, 241)), 1.0)), 'country multipliers'],
    'no features' => [fn (): array => CreativeFeatures::make()->toArray(), 'at least one feature'],
    'a utility max price' => [fn (): TemplateDefinition => TemplateDefinition::utility('order_update', 'en')->maxPrice(MaxPrice::perThousandDeliveries(1000)), 'marketing templates'],
    'utility creative features' => [fn (): TemplateDefinition => TemplateDefinition::utility('order_update', 'en')->creativeFeatures(CreativeFeatures::make()->optOut(CreativeFeature::TextFormatting)), 'marketing templates'],
]);

it('reads marketing message clicks and landing page views', function (): void {
    $click = parsedWebhook('marketing-link-click')->linkClicks()[0];
    $view = parsedWebhook('marketing-landing-page-view')->landingPageViews()[0];

    expect($click->onCallToAction())->toBeTrue()
        ->and($click->onBody())->toBeFalse()
        ->and($click->productId)->toBe('sku_id')
        ->and($click->clickId)->toBe('click_id')
        ->and($click->at?->getTimestamp())->toBe(1739321024)
        ->and($view->trackingToken)->toBe('example_token')
        ->and($view->follows($click))->toBeTrue()
        ->and(parsedWebhook('marketing-link-click')->updates())->toEqual(parsedWebhook('marketing-link-click')->linkClicks())
        ->and($click->dedupeKey())->toBe(parsedWebhook('marketing-link-click')->linkClicks()[0]->dedupeKey())
        ->and($click->dedupeKey())->not->toBe($view->dedupeKey());
});

it('skips user actions Meta adds later', function (): void {
    $notification = Webhook::parse((string) json_encode(['object' => 'whatsapp_business_account', 'entry' => [['id' => '1', 'changes' => [[
        'field' => 'messages',
        'value' => ['metadata' => ['phone_number_id' => '106540352242922'], 'user_actions' => [['action_type' => 'add_to_cart', 'timestamp' => '1739321024']]],
    ]]]]]));

    expect($notification->updates())->toBe([]);
});

it('matches landing page views by click ID when there is no tracking token', function (): void {
    $click = new LinkClick(null, 'body', 'click_1', null, null);

    expect((new LandingPageView(null, 'click_1', null))->follows($click))->toBeTrue()
        ->and((new LandingPageView(null, 'click_2', 'token'))->follows($click))->toBeFalse()
        ->and((new LandingPageView(null, null, null))->follows($click))->toBeFalse();
});

it('reads the cost of max price messages and Marketing Messages API pricing', function (): void {
    $pricing = Pricing::from(['billable' => true, 'pricing_model' => 'PMP', 'category' => 'marketing_lite_dynamic', 'type' => 'regular', 'cost' => ['amount' => 0.035, 'currency' => 'USD']]);

    expect($pricing->cost)->toBe(0.035)
        ->and($pricing->currency)->toBe('USD')
        ->and($pricing->sentThroughMarketingMessagesApi())->toBeTrue()
        ->and(Pricing::from(['category' => 'marketing'])->sentThroughMarketingMessagesApi())->toBeFalse()
        ->and(PricingCategory::from('MARKETING_LITE_DYNAMIC'))->toBe(PricingCategory::MarketingLiteDynamic)
        ->and(TemplateDataPoint::from(['template_id' => '1421988012088524', 'cost' => [['type' => 'amount_spent', 'value' => 0.01], ['type' => 'amount_spent_max_price', 'value' => 0.01]]])->amountSpentAtMaxPrice)->toBe(0.01);
});

it('fakes marketing messages and their settings', function (): void {
    $fake = new ClientFake;
    $fake->marketingMessages()->setReachEstimate(new ReachEstimate('USD', [new ReachEstimatePoint(400, 1000, 500, 570, 389.74, 390.74)]));

    $sent = $fake->marketingMessages()->send(Template::to('+16505551234')->name('weekend_offer', 'en_US'), policy: ProductPolicy::Strict);
    $fake->marketingMessages()->disableOnCloudApi();
    $fake->marketingMessages()->updateCreativeFeatures(CreativeFeatures::make()->optIn(CreativeFeature::HeadlineExtraction));
    $fake->marketingMessages()->setOnboardingStatus('ELIGIBLE');
    $settings = $fake->marketingMessages()->settings();

    expect($sent->messageId)->toBe('wamid.fake.1')
        ->and($fake->marketingMessages()->sent()[0]->policy)->toBe(ProductPolicy::Strict)
        ->and($fake->messages()->sent())->toBe([])
        ->and($settings->disabledOnCloudApi)->toBeTrue()
        ->and($settings->isEligible())->toBeTrue()
        ->and($settings->creativeFeatures->isOptedIn(CreativeFeature::HeadlineExtraction))->toBeTrue()
        ->and($fake->marketingMessages()->estimateReach(['IN'])->estimates[0]->maxPrice)->toBe(400)
        ->and(fn (): SendResponse => $fake->marketingMessages()->send(Template::to('US.13491208655302741918')->name('sale', 'en'), bidMultiplier: 2.0))->toThrow(InvalidRequest::class);

    $fake->marketingMessages()->failWith(FakeErrors::invalidParameter('Marketing templates disabled for Cloud API'));

    expect(fn (): MarketingSettings => $fake->marketingMessages()->settings())->toThrow(GraphException::class);
});

it('fakes template max prices with Meta\'s update rules', function (): void {
    $fake = new ClientFake;
    $id = $fake->templates()->create(TemplateDefinition::marketing('sale', 'en')
        ->body(Body::text('Sale!'))
        ->creativeFeatures(CreativeFeatures::make()->optOut(CreativeFeature::ImageTouchups))
        ->maxPrice(MaxPrice::perThousandDeliveries(1000)->withCountryMultipliers(['IN' => 1.2])))->id;

    $fake->templates()->update($id, TemplateUpdate::make()->maxPrice(MaxPrice::perThousandDeliveries(2000)));
    $kept = $fake->templates()->optimization($id);
    $fake->templates()->update($id, TemplateUpdate::make()->maxPrice(MaxPrice::perThousandDeliveries(2000)->withoutCountryMultipliers()));
    $cleared = $fake->templates()->optimization($id);
    $fake->templates()->update($id, TemplateUpdate::make()->rateCardPricing());

    expect($kept->maxPrice?->perThousandDeliveries)->toBe(2000)
        ->and($kept->maxPrice?->countryMultipliers)->toBe(['IN' => 1.2])
        ->and($kept->creativeFeatures->isOptedIn(CreativeFeature::ImageTouchups))->toBeFalse()
        ->and($cleared->maxPrice?->countryMultipliers)->toBe([])
        ->and($fake->templates()->optimization($id)->maxPrice)->toBeNull();
});

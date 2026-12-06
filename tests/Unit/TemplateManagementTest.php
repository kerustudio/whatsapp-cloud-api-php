<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateComparison;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateGroupInfo;
use KeruStudio\WhatsAppCloudApi\Templates\ComparisonWindow;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Body;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\SupportedApp;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateUpdate;
use KeruStudio\WhatsAppCloudApi\Templates\Library\LibraryButton;
use KeruStudio\WhatsAppCloudApi\Templates\Library\LibraryTemplate;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;
use KeruStudio\WhatsAppCloudApi\WhatsApp;

/**
 * @return array<string, string>
 */
function templateQuery(Graph $graph, int $index = 0): array
{
    parse_str($graph->request($index)->getUri()->getQuery(), $query);

    /** @var array<string, string> $query */
    return $query;
}

it('searches the template library and reads Meta\'s sample template', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['data' => [[
        'name' => 'low_balance_warning_1',
        'language' => 'en_US',
        'category' => 'UTILITY',
        'topic' => 'PAYMENTS',
        'usecase' => 'LOW_BALANCE_WARNING',
        'industry' => ['FINANCIAL_SERVICES'],
        'header' => 'Your account balance is low',
        'body' => "Hi {{1}},\nThis is to notify you that your {{2}} in your {{3}} account…",
        'body_params' => ['Jim', 'available funds', 'CS Mutual checking plus'],
        'body_param_types' => ['TEXT', 'TEXT', 'TEXT'],
        'buttons' => [
            ['type' => 'URL', 'text' => 'Make a deposit', 'url' => 'https://www.example.com/'],
            ['type' => 'PHONE_NUMBER', 'text' => 'Call us', 'phone_number' => '+18005551234'],
        ],
        'id' => '7147013345418927',
    ]], 'paging' => ['cursors' => ['after' => 'QVFI']]])]);

    $page = $client->templates()->searchLibrary('payments', topic: 'PAYMENTS', industry: 'FINANCIAL_SERVICES', category: TemplateCategory::Utility);
    $template = $page->items[0];

    expect((string) $graph->request()->getUri())->toStartWith('https://graph.facebook.com/v27.0/message_template_library?')
        ->and(templateQuery($graph))->toBe(['search' => 'payments', 'topic' => 'PAYMENTS', 'industry' => 'FINANCIAL_SERVICES', 'category' => 'UTILITY'])
        ->and($template->id)->toBe('7147013345418927')
        ->and($template->name)->toBe('low_balance_warning_1')
        ->and($template->useCase)->toBe('LOW_BALANCE_WARNING')
        ->and($template->industries)->toBe(['FINANCIAL_SERVICES'])
        ->and($template->header)->toBe('Your account balance is low')
        ->and($template->bodyParameters[0])->toBe('Jim')
        ->and($template->bodyParameterTypes)->toBe(['TEXT', 'TEXT', 'TEXT'])
        ->and($template->buttons[1]['phone_number'])->toBe('+18005551234')
        ->and($page->after)->toBe('QVFI');
});

it('creates a template from the library as Meta\'s sample does', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['id' => '1018221123456789', 'status' => 'APPROVED', 'category' => 'UTILITY'])]);

    $creation = $client->templates()->createFromLibrary(
        LibraryTemplate::make('my_delivery_update', 'delivery_update_1', 'en_US')
            ->buttons(LibraryButton::url('https://www.example.com/{{1}}', 'https://www.example.com/order_update')),
    );

    expect((string) $graph->request()->getUri())->toBe('https://graph.facebook.com/v27.0/102290129340398/message_templates')
        ->and($graph->body())->toBe([
            'name' => 'my_delivery_update',
            'language' => 'en_US',
            'category' => 'UTILITY',
            'library_template_name' => 'delivery_update_1',
            'library_template_button_inputs' => [
                ['type' => 'URL', 'url' => ['base_url' => 'https://www.example.com/{{1}}', 'url_suffix_example' => 'https://www.example.com/order_update']],
            ],
        ])
        ->and($creation->status())->toBe(TemplateStatus::Approved);
});

it('creates an authentication template from the library with its optional lines', function (): void {
    $template = LibraryTemplate::make('verify_login', 'verify_otp_usecase', 'en_US', TemplateCategory::Authentication)
        ->buttons(LibraryButton::oneTapOtp([SupportedApp::android('com.example.luckyshrub', 'K8a/AINcGX7')]), LibraryButton::phoneNumber('+16315551010'))
        ->withSecurityRecommendation()
        ->withContactNumber()
        ->codeExpiresAfter(5);

    expect($template->toArray())->toBe([
        'name' => 'verify_login',
        'language' => 'en_US',
        'category' => 'AUTHENTICATION',
        'library_template_name' => 'verify_otp_usecase',
        'library_template_button_inputs' => [
            ['type' => 'OTP', 'otp_type' => 'ONE_TAP', 'supported_apps' => [['package_name' => 'com.example.luckyshrub', 'signature_hash' => 'K8a/AINcGX7']]],
            ['type' => 'PHONE_NUMBER', 'phone_number' => '+16315551010'],
        ],
        'library_template_body_inputs' => [
            'add_security_recommendation' => true,
            'add_contact_number' => true,
            'code_expiration_minutes' => 5,
        ],
    ]);
});

it('refuses library templates Meta would reject', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidRequest::class, $message);
})->with([
    'a marketing category' => [fn (): LibraryTemplate => LibraryTemplate::make('promo', 'delivery_update_1', 'en_US', TemplateCategory::Marketing), 'must be UTILITY or AUTHENTICATION'],
    'an invalid name' => [fn (): LibraryTemplate => LibraryTemplate::make('My Template', 'delivery_update_1', 'en_US'), 'lowercase letters'],
    'a URL variable without an example' => [fn (): LibraryButton => LibraryButton::url('https://www.example.com/{{1}}'), 'needs an example'],
    'an example without a variable' => [fn (): LibraryButton => LibraryButton::url('https://www.example.com/', 'https://www.example.com/a'), 'no variable'],
    'zero-tap without the terms' => [fn (): LibraryButton => LibraryButton::zeroTapOtp([SupportedApp::android('com.example.app', 'K8a/AINcGX7')], false), 'zero-tap terms'],
    'one-tap without apps' => [fn (): LibraryButton => LibraryButton::oneTapOtp([]), 'supported app'],
    'a code that expires too late' => [fn (): LibraryTemplate => LibraryTemplate::make('verify', 'verify_otp_usecase', 'en_US', TemplateCategory::Authentication)->codeExpiresAfter(91), 'code expiration'],
]);

it('compares two templates over one of Meta\'s windows and reads its sample', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['data' => [
        ['metric' => 'BLOCK_RATE', 'type' => 'RELATIVE', 'order_by_relative_metric' => ['1533406637136032', '5289179717853347']],
        ['metric' => 'MESSAGE_SENDS', 'type' => 'NUMBER_VALUES', 'number_values' => [['key' => '5289179717853347', 'value' => 1273], ['key' => '1533406637136032', 'value' => 1042]]],
        ['metric' => 'TOP_BLOCK_REASON', 'type' => 'STRING_VALUES', 'string_values' => [['key' => '5289179717853347', 'value' => 'UNKNOWN_BLOCK_REASON'], ['key' => '1533406637136032', 'value' => 'SPAM']]],
    ]])]);

    $comparison = $client->templates()->compare('5289179717853347', '1533406637136032', ComparisonWindow::Week);
    $query = templateQuery($graph);

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/5289179717853347/compare')
        ->and($query['template_ids'])->toBe('[1533406637136032]')
        ->and((int) $query['end'] - (int) $query['start'])->toBe(604800)
        ->and((int) $query['end'])->toBeGreaterThanOrEqual(time() - 5)
        ->and($comparison->lowerBlockRate())->toBe('1533406637136032')
        ->and($comparison->sends)->toBe(['5289179717853347' => 1273, '1533406637136032' => 1042])
        ->and($comparison->topBlockReasons['1533406637136032'])->toBe('SPAM');
});

it('archives and unarchives templates, reading Meta\'s failures', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['archived_templates' => ['1387372356726668'], 'failed_templates' => ['1387372356726669' => 'Only approved or rejected templates can be archived']]),
        graphJson(['unarchived_templates' => ['1387372356726668'], 'failed_templates' => []]),
    ]);

    $archived = $client->templates()->archive('1387372356726668', '1387372356726669');
    $unarchived = $client->templates()->unarchive('1387372356726668');

    expect((string) $graph->request()->getUri())->toBe('https://graph.facebook.com/v27.0/102290129340398/message_templates/archive')
        ->and($graph->body())->toBe(['hsm_ids' => ['1387372356726668', '1387372356726669']])
        ->and($archived->succeeded)->toBe(['1387372356726668'])
        ->and($archived->failed)->toBe(['1387372356726669' => 'Only approved or rejected templates can be archived'])
        ->and($archived->hasFailures())->toBeTrue()
        ->and((string) $graph->request(1)->getUri())->toEndWith('/message_templates/unarchive')
        ->and($unarchived->succeeded)->toBe(['1387372356726668'])
        ->and($unarchived->hasFailures())->toBeFalse();
});

it('migrates templates from another account and reads Meta\'s sample', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'migrated_templates' => ['1473688840035974', '6162904357082268'],
        'failed_templates' => ['1019496902803242' => 'Incorrect category', '259672276895259' => 'Formatting error - dangling parameter'],
    ])]);

    $result = $client->templates()->migrateFrom('104996122399160', page: 0, count: 200);

    expect((string) $graph->request()->getUri())->toBe('https://graph.facebook.com/v27.0/102290129340398/migrate_message_templates')
        ->and($graph->body())->toBe(['source_waba_id' => '104996122399160', 'page_number' => 0, 'count' => 200])
        ->and($result->succeeded)->toBe(['1473688840035974', '6162904357082268'])
        ->and($result->failed['259672276895259'])->toBe('Formatting error - dangling parameter');
});

it('migrates chosen templates again', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['migrated_templates' => ['1019496902803242'], 'failed_templates' => []])]);

    $client->templates()->migrateFrom('104996122399160', ['1019496902803242']);

    expect($graph->body())->toBe(['source_waba_id' => '104996122399160', 'template_ids' => ['1019496902803242']]);
});

it('refuses template batches Meta would reject', function (Closure $call, string $message): void {
    [$client] = fakeGraph([]);

    expect(fn () => $call($client->templates()))->toThrow(InvalidRequest::class, $message);
})->with([
    'archiving nothing' => [fn ($templates) => $templates->archive(), 'template IDs'],
    'archiving more than 100' => [fn ($templates) => $templates->archive(...array_map(strval(...), range(1, 101))), 'template IDs'],
    'a name for an ID' => [fn ($templates) => $templates->unarchive('order_update'), 'is not numeric'],
    'migrating more than 500 at once' => [fn ($templates) => $templates->migrateFrom('104996122399160', count: 501), 'migration count'],
    'a negative migration page' => [fn ($templates) => $templates->migrateFrom('104996122399160', page: -1), 'migration page'],
    'comparing with a name' => [fn ($templates) => $templates->compare('5289179717853347', 'order_update'), 'is not numeric'],
]);

it('turns link tracking off as Meta documents, with the template\'s category', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true])]);

    $client->templates()->update('245435364965041', TemplateUpdate::make()->category(TemplateCategory::Marketing)->linkTracking(false));

    expect($graph->body())->toBe(['category' => 'MARKETING', 'cta_url_link_tracking_opted_out' => true])
        ->and(fn (): array => TemplateUpdate::make()->linkTracking(true)->toArray())->toThrow(InvalidRequest::class, 'current category')
        ->and(TemplateDefinition::marketing('promo', 'en')->body(Body::text('Sale!'))->withoutLinkTracking()->toArray())->toHaveKey('cta_url_link_tracking_opted_out', true)
        ->and(TemplateDefinition::marketing('promo', 'en')->body(Body::text('Sale!'))->toArray())->not->toHaveKey('cta_url_link_tracking_opted_out');
});

it('reads whether a template came from the library and tracks link clicks', function (): void {
    [$client] = fakeGraph([graphJson(['id' => '1018221123456789', 'name' => 'my_delivery_update', 'library_template_name' => 'delivery_update_1', 'cta_url_link_tracking_opted_out' => true])]);

    $template = $client->templates()->retrieve('1018221123456789');

    expect($template->libraryTemplateName)->toBe('delivery_update_1')
        ->and($template->linkTrackingOptedOut)->toBeTrue();
});

it('manages template groups as Meta\'s samples do', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['id' => '9020555671393375']),
        graphJson([
            'name' => 'Black Friday 2024',
            'description' => 'US-based Black Friday sale 2024 templates.',
            'creation_time' => '2025-01-06T23:05:12+0000',
            'update_time' => '2025-01-06T23:05:12+0000',
            'whatsapp_business_account' => ['id' => '102290129340398', 'name' => 'Lucky Shrub'],
            'whatsapp_business_templates' => [
                'data' => [['name' => 'black_friday_2024_carousel_media_header_cards', 'language' => 'en_US', 'status' => 'APPROVED', 'category' => 'MARKETING', 'id' => '1945418102598215']],
                'paging' => ['cursors' => ['before' => 'QVFIU', 'after' => 'QVFIV']],
            ],
            'id' => '9020555671393375',
        ]),
        graphJson(['success' => true]),
        graphJson(['success' => true]),
    ]);

    $id = $client->templateGroups()->create('Black Friday 2024', ['278077987957091', '1945418102598215', '1035843174854974'], 'US-based Black Friday sale 2024 templates.');
    $group = $client->templateGroups()->retrieve($id);
    $client->templateGroups()->update($id, add: ['844006344365270', '1188657612184382'], remove: ['1035843174854974']);
    $client->templateGroups()->delete($id);

    expect((string) $graph->request()->getUri())->toBe('https://graph.facebook.com/v27.0/102290129340398/template_groups')
        ->and($graph->body())->toBe([
            'name' => 'Black Friday 2024',
            'description' => 'US-based Black Friday sale 2024 templates.',
            'whatsapp_business_templates' => [278077987957091, 1945418102598215, 1035843174854974],
        ])
        ->and($id)->toBe('9020555671393375')
        ->and($group->name)->toBe('Black Friday 2024')
        ->and($group->createdAt?->format('Y-m-d'))->toBe('2025-01-06')
        ->and($group->templates->items[0]->name)->toBe('black_friday_2024_carousel_media_header_cards')
        ->and($group->templates->after)->toBe('QVFIV')
        ->and((string) $graph->request(2)->getUri())->toBe('https://graph.facebook.com/v27.0/9020555671393375')
        ->and($graph->body(2))->toBe(['add_templates' => [844006344365270, 1188657612184382], 'remove_templates' => [1035843174854974]])
        ->and($graph->request(3)->getMethod())->toBe('DELETE');
});

it('refuses template group changes Meta would reject', function (Closure $call, string $message): void {
    [$client] = fakeGraph([]);

    expect(fn () => $call($client->templateGroups()))->toThrow(InvalidRequest::class, $message);
})->with([
    'a group without templates' => [fn ($groups) => $groups->create('Black Friday', []), 'template IDs'],
    'a name over 256 characters' => [fn ($groups) => $groups->create(str_repeat('a', 257), ['1']), 'template group name'],
    'a description over 512 characters' => [fn ($groups) => $groups->create('Black Friday', ['1'], str_repeat('a', 513)), 'template group description'],
    'a template name for an ID' => [fn ($groups) => $groups->create('Black Friday', ['order_update']), 'is not numeric'],
    'an update that changes nothing' => [fn ($groups) => $groups->update('9020555671393375'), 'changes nothing'],
]);

it('needs the business account ID for template groups', function (): void {
    WhatsApp::client('token', '106540352242922')->templateGroups();
})->throws(InvalidConfiguration::class);

it('fakes archiving with Meta\'s rules and restores the earlier status', function (): void {
    $fake = new ClientFake;
    $approved = $fake->templates()->create(TemplateDefinition::utility('order_update', 'en')->body(Body::text('Your order shipped.')))->id;
    $pending = $fake->templates()->create(TemplateDefinition::utility('order_delay', 'en')->body(Body::text('Your order is late.')))->id;
    $fake->templates()->setStatus($approved, TemplateStatus::Approved);

    $archived = $fake->templates()->archive($approved, $pending);

    expect($archived->succeeded)->toBe([$approved])
        ->and($archived->failed)->toBe([$pending => 'Only approved or rejected templates can be archived'])
        ->and($fake->templates()->retrieve($approved)->status())->toBe(TemplateStatus::Archived)
        ->and($fake->templates()->unarchive($approved, $pending)->failed)->toBe([$pending => 'Template is not archived'])
        ->and($fake->templates()->retrieve($approved)->status())->toBe(TemplateStatus::Approved);
});

it('fakes the library, comparisons and migrations', function (): void {
    $fake = new ClientFake;
    $fake->templates()->addLibraryTemplate('7147013345418927', 'delivery_update_1', ['topic' => 'ORDER_MANAGEMENT', 'body' => 'Your order {{1}} is on its way.']);

    $creation = $fake->templates()->createFromLibrary(LibraryTemplate::make('my_delivery_update', 'delivery_update_1', 'en_US'));
    $other = $fake->templates()->create(TemplateDefinition::utility('order_update', 'en')->body(Body::text('Your order shipped.')))->id;
    $fake->templates()->setComparison($creation->id, $other, new TemplateComparison([$other, $creation->id], [], []));

    expect($fake->templates()->searchLibrary('on its way')->items)->toHaveCount(1)
        ->and($fake->templates()->searchLibrary(topic: 'PAYMENTS')->items)->toBe([])
        ->and($creation->status())->toBe(TemplateStatus::Approved)
        ->and($fake->templates()->retrieve($creation->id)->libraryTemplateName)->toBe('delivery_update_1')
        ->and($fake->templates()->compare($creation->id, $other)->lowerBlockRate())->toBe($other)
        ->and($fake->templates()->migrateFrom('104996122399160', ['1019496902803242'])->succeeded)->toBe(['1019496902803242'])
        ->and($fake->templates()->migrations())->toBe([['sourceAccountId' => '104996122399160', 'templateIds' => ['1019496902803242']]])
        ->and(fn (): TemplateCreation => $fake->templates()->createFromLibrary(LibraryTemplate::make('other', 'unknown_1', 'en_US')))->toThrow(GraphException::class);
});

it('fakes template groups with Meta\'s rules', function (): void {
    $fake = new ClientFake;
    $first = $fake->templates()->create(TemplateDefinition::utility('order_update', 'en')->body(Body::text('Your order shipped.')))->id;
    $second = $fake->templates()->create(TemplateDefinition::utility('order_delay', 'en')->body(Body::text('Your order is late.')))->id;

    $group = $fake->templateGroups()->create('Orders', [$first]);
    $fake->templateGroups()->update($group, description: 'Order updates', add: [$second], remove: [$first]);

    expect($fake->templateGroups()->retrieve($group)->templates->items[0]->id)->toBe($second)
        ->and($fake->templateGroups()->retrieve($group)->description)->toBe('Order updates')
        ->and(fn (): string => $fake->templateGroups()->create('Orders', [$first]))->toThrow(GraphException::class, 'already exists')
        ->and(fn (): string => $fake->templateGroups()->create('Delays', [$second]))->toThrow(GraphException::class, 'one template group')
        ->and(fn (): string => $fake->templateGroups()->create('Unknown', ['1']))->toThrow(GraphException::class);

    $fake->templateGroups()->delete($group);

    expect(fn (): TemplateGroupInfo => $fake->templateGroups()->retrieve($group))->toThrow(GraphException::class);
});

<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\FlowCategory;
use KeruStudio\WhatsAppCloudApi\Flows\FlowStatus;
use KeruStudio\WhatsAppCloudApi\Resources\Flows;
use KeruStudio\WhatsAppCloudApi\Responses\Flows\FlowInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Health\HealthLevel;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;
use KeruStudio\WhatsAppCloudApi\WhatsApp;

const FLOW_JSON = '{"version":"5.0","screens":[{"id":"WELCOME_SCREEN","layout":{"type":"SingleColumnLayout","children":[]},"title":"Welcome","terminal":true,"success":true,"data":{}}]}';

/**
 * @return array<string, mixed>
 */
function flowValidationError(): array
{
    return [
        'error' => 'INVALID_PROPERTY_VALUE',
        'error_type' => 'FLOW_JSON_ERROR',
        'message' => "Invalid value found for property 'type'.",
        'line_start' => 10, 'line_end' => 10, 'column_start' => 21, 'column_end' => 34,
        'pointers' => [['line_start' => 10, 'line_end' => 10, 'column_start' => 21, 'column_end' => 34, 'path' => 'screens [0]. layout.children [0].type']],
    ];
}

it('needs a WhatsApp Business Account ID', function (): void {
    expect(fn (): Flows => WhatsApp::client('token', '106540352242922')->flows())
        ->toThrow(InvalidConfiguration::class, 'Flows belong to a WhatsApp Business Account');
});

it('creates a published flow in one request, as Meta\'s sample does', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['id' => '1234567890', 'success' => true, 'validation_errors' => [flowValidationError()]])]);

    $created = $client->flows()->create('My first flow', [FlowCategory::Other], FLOW_JSON, publish: true, endpointUri: 'https://example.com/flow');

    expect($graph->request()->getMethod())->toBe('POST')
        ->and($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398/flows')
        ->and($graph->body())->toBe([
            'name' => 'My first flow',
            'categories' => ['OTHER'],
            'flow_json' => FLOW_JSON,
            'publish' => true,
            'endpoint_uri' => 'https://example.com/flow',
        ])
        ->and($created->id)->toBe('1234567890')
        ->and($created->isValid())->toBeFalse()
        ->and($created->validationErrors[0]->message)->toBe("Invalid value found for property 'type'.")
        ->and($created->validationErrors[0]->lineStart)->toBe(10)
        ->and($created->validationErrors[0]->paths)->toBe(['screens [0]. layout.children [0].type']);
});

it('encodes Flow JSON given as an array, and clones flows', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['id' => '2'])]);

    $client->flows()->create('Copy', [FlowCategory::Survey, FlowCategory::Survey], ['version' => '5.0', 'screens' => []], cloneFlowId: '1');

    expect($graph->body())->toBe(['name' => 'Copy', 'categories' => ['SURVEY'], 'flow_json' => '{"version":"5.0","screens":[]}', 'clone_flow_id' => '1']);
});

it('refuses flows Meta would reject', function (Closure $call, string $message): void {
    [$client] = fakeGraph([]);

    expect(fn () => $call($client->flows()))->toThrow(InvalidRequest::class, $message);
})->with([
    'no categories' => [fn ($flows) => $flows->create('A', []), 'at least one category'],
    'publish without json' => [fn ($flows) => $flows->create('A', [FlowCategory::Other], publish: true), 'with its Flow JSON'],
    'invalid json' => [fn ($flows) => $flows->create('A', [FlowCategory::Other], '{nope'), 'not valid JSON'],
    'json list' => [fn ($flows) => $flows->create('A', [FlowCategory::Other], '[1]'), 'must be a JSON object'],
    'http endpoint' => [fn ($flows) => $flows->create('A', [FlowCategory::Other], endpointUri: 'http://example.com'), 'https URL'],
    'blank name' => [fn ($flows) => $flows->create(' ', [FlowCategory::Other]), 'flow name is empty'],
    'odd ID' => [fn ($flows) => $flows->publish('flow-1'), 'is not numeric'],
    'empty update' => [fn ($flows) => $flows->update('1'), 'changes nothing'],
    'too many migrations' => [fn ($flows) => $flows->migrate('1', ...array_fill(0, 101, 'a')), 'between 1 and 100'],
]);

it('updates metadata', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true])]);

    $client->flows()->update('1', name: 'New flow name', categories: [FlowCategory::ContactUs], applicationId: '530117429394781');

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/1')
        ->and($graph->body())->toBe(['name' => 'New flow name', 'categories' => ['CONTACT_US'], 'application_id' => '530117429394781']);
});

it('uploads Flow JSON as the form Meta asks for', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true, 'validation_errors' => []])]);

    $errors = $client->flows()->updateJson('1', FLOW_JSON);
    $body = (string) $graph->request()->getBody();

    expect($errors)->toBe([])
        ->and($graph->request()->getUri()->getPath())->toBe('/v27.0/1/assets')
        ->and($graph->request()->getHeaderLine('Content-Type'))->toStartWith('multipart/form-data; boundary=')
        ->and($body)->toContain("name=\"name\"\r\n\r\nflow.json\r\n")
        ->and($body)->toContain("name=\"asset_type\"\r\n\r\nFLOW_JSON\r\n")
        ->and($body)->toContain("name=\"file\"; filename=\"flow.json\"\r\nContent-Type: application/json\r\n\r\n".FLOW_JSON."\r\n");
});

it('lists flows and reads their details and health', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['data' => [
            ['id' => '1', 'name' => 'flow 1', 'status' => 'DRAFT', 'categories' => ['CONTACT_US'], 'validation_errors' => []],
            ['id' => '2', 'name' => 'flow 2', 'status' => 'PUBLISHED', 'categories' => ['SURVEY', 'NEW_ONE'], 'validation_errors' => []],
        ], 'paging' => ['cursors' => ['before' => 'QVFIb', 'after' => 'QVFIa']]]),
        graphJson([
            'id' => '1', 'name' => 'flow 1', 'status' => 'DRAFT', 'categories' => ['LEAD_GENERATION'], 'validation_errors' => [],
            'json_version' => '3.0', 'data_api_version' => '3.0', 'endpoint_uri' => 'https://example.com',
            'health_status' => [
                'can_send_message' => 'BLOCKED',
                'entities' => [
                    ['entity_type' => 'FLOW', 'id' => '1', 'can_send_message' => 'BLOCKED', 'errors' => [
                        ['error_code' => 131000, 'error_description' => 'endpoint_uri: You need to set the endpoint URI before you can send or publish a flow.', 'possible_solution' => '/documentation/business-messaging/whatsapp/flows/guides/flowjson'],
                    ]],
                    ['entity_type' => 'APP', 'id' => '5', 'can_send_message' => 'LIMITED', 'additional_info' => ['Your app is not subscribed to the message webhook.']],
                ],
            ],
        ]),
    ]);

    $page = $client->flows()->list(limit: 2);
    parse_str($graph->request()->getUri()->getQuery(), $listQuery);

    $flow = $client->flows()->retrieve('1', healthForPhoneNumberId: '106540352242922');
    parse_str($graph->request(1)->getUri()->getQuery(), $query);

    expect($listQuery)->toBe(['fields' => FlowInfo::LIST_FIELDS, 'limit' => '2'])
        ->and($page->items)->toHaveCount(2)
        ->and($page->hasMore)->toBeFalse()
        ->and($page->items[1]->status())->toBe(FlowStatus::Published)
        ->and($page->items[1]->categories())->toBe([FlowCategory::Survey])
        ->and($page->items[1]->categoryValues)->toBe(['SURVEY', 'NEW_ONE'])
        ->and($query['fields'])->toEndWith('health_status.phone_number(106540352242922)')
        ->and($flow->jsonVersion)->toBe('3.0')
        ->and($flow->endpointUri)->toBe('https://example.com')
        ->and($flow->healthStatus?->canSend())->toBeFalse()
        ->and($flow->healthStatus?->errors()[0]->code)->toBe(131000)
        ->and($flow->healthStatus?->entities[1]->canSendMessage)->toBe(HealthLevel::Limited)
        ->and($flow->healthStatus?->entities[1]->additionalInfo)->toBe(['Your app is not subscribed to the message webhook.']);
});

it('gets a preview link and builds the interactive one', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['preview' => [
        'preview_url' => 'https://business.facebook.com/wa/manage/flows/550/preview/?token=b9d6',
        'expires_at' => '2023-05-21T11:18:09+0000',
    ], 'id' => '1'])]);

    $preview = $client->flows()->preview('1', invalidate: true);
    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect($query)->toBe(['fields' => 'preview.invalidate(true)'])
        ->and($preview->expiresAt?->format(DATE_ATOM))->toBe('2023-05-21T11:18:09+00:00')
        ->and($preview->interactive(screen: 'FIRST_SCREEN', data: ['screen_heading' => 'hello world'], debug: true))
        ->toBe('https://business.facebook.com/wa/manage/flows/550/preview/?token=b9d6&interactive=true&flow_action=navigate&flow_action_payload=%7B%22screen%22%3A%22FIRST_SCREEN%22%2C%22data%22%3A%7B%22screen_heading%22%3A%22hello%20world%22%7D%7D&debug=true')
        ->and($preview->interactive(flowToken: 'abc', phoneNumber: '15550051310'))
        ->toBe('https://business.facebook.com/wa/manage/flows/550/preview/?token=b9d6&interactive=true&flow_token=abc&flow_action=data_exchange&phone_number=15550051310');
});

it('publishes, deprecates, deletes and lists assets at Meta\'s endpoints', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['success' => true]), graphJson(['success' => true]), graphJson(['success' => true]),
        graphJson(['data' => [['name' => 'flow.json', 'asset_type' => 'FLOW_JSON', 'download_url' => 'https://scontent.xx.fbcdn.net/m1/v/t0']]]),
    ]);

    $client->flows()->publish('1');
    $client->flows()->deprecate('1');
    $client->flows()->delete('1');
    $assets = $client->flows()->assets('1');

    expect([$graph->request()->getMethod(), $graph->request()->getUri()->getPath()])->toBe(['POST', '/v27.0/1/publish'])
        ->and((string) $graph->request()->getBody())->toBe('')
        ->and([$graph->request(1)->getMethod(), $graph->request(1)->getUri()->getPath()])->toBe(['POST', '/v27.0/1/deprecate'])
        ->and([$graph->request(2)->getMethod(), $graph->request(2)->getUri()->getPath()])->toBe(['DELETE', '/v27.0/1'])
        ->and($graph->request(3)->getUri()->getPath())->toBe('/v27.0/1/assets')
        ->and($assets->items[0]->type)->toBe('FLOW_JSON')
        ->and($assets->items[0]->downloadUrl)->toBe('https://scontent.xx.fbcdn.net/m1/v/t0');
});

it('migrates flows and reports those that failed', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'migrated_flows' => [['source_name' => 'appointment-booking', 'source_id' => '1234', 'migrated_id' => '5678']],
        'failed_flows' => [['source_name' => 'lead-gen', 'error_code' => '4233041', 'error_message' => 'Flows Migration Error: Flow with the same name exists in destination WABA.']],
    ])]);

    $migration = $client->flows()->migrate('104996122399160', 'appointment-booking', 'lead-gen');
    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398/migrate_flows')
        ->and($query)->toBe(['source_waba_id' => '104996122399160', 'source_flow_names' => '["appointment-booking","lead-gen"]'])
        ->and($migration->migrated)->toBe(['appointment-booking' => '5678'])
        ->and($migration->failed)->toBe(['lead-gen' => 'Flows Migration Error: Flow with the same name exists in destination WABA.'])
        ->and($migration->isComplete())->toBeFalse();
});

it('fakes the flow lifecycle with Meta\'s rules', function (): void {
    $flows = (new ClientFake)->flows();

    $id = $flows->create('Sign up', [FlowCategory::SignUp])->id;

    expect(fn () => $flows->publish($id))->toThrow(GraphException::class, 'needs its Flow JSON')
        ->and(fn () => $flows->deprecate($id))->toThrow(GraphException::class, 'Only published');

    $flows->updateJson($id, FLOW_JSON);
    $flows->update($id, name: 'Join us');

    expect($flows->assets($id)->items[0]->name)->toBe('flow.json');

    $flows->publish($id);

    expect($flows->retrieve($id)->status())->toBe(FlowStatus::Published)
        ->and($flows->retrieve($id)->name)->toBe('Join us')
        ->and(fn () => $flows->delete($id))->toThrow(GraphException::class, 'Only draft');

    $flows->updateJson($id, FLOW_JSON);

    expect($flows->retrieve($id)->status())->toBe(FlowStatus::Draft);

    $flows->publish($id);
    $flows->deprecate($id);

    expect(fn (): array => $flows->updateJson($id, FLOW_JSON))->toThrow(GraphException::class, "Deprecated flows can't be edited")
        ->and(fn () => $flows->update($id, name: 'Again'))->toThrow(GraphException::class, "Deprecated flows can't be edited");

    $draft = $flows->create('Draft', [FlowCategory::Other], cloneFlowId: $id)->id;

    expect($flows->retrieve($id)->status())->toBe(FlowStatus::Deprecated)
        ->and($flows->assets($draft)->items)->toHaveCount(1)
        ->and($flows->preview($draft)->url)->toContain($draft)
        ->and($flows->migrate('104996122399160', 'lead-gen')->migrated)->toHaveKey('lead-gen')
        ->and($flows->list()->items)->toHaveCount(3);

    $flows->delete($draft);
    $flows->setStatus($id, FlowStatus::Throttled);

    expect($flows->list()->items)->toHaveCount(2)
        ->and($flows->retrieve($id)->status())->toBe(FlowStatus::Throttled)
        ->and(fn (): FlowInfo => $flows->retrieve('999'))->toThrow(GraphException::class);
});

<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Resources\Templates;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Templates\TemplateInfo;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Body;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateUpdate;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateCategory;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;
use KeruStudio\WhatsAppCloudApi\WhatsApp;

const TEMPLATES_URL = 'https://graph.facebook.com/v27.0/102290129340398/message_templates';

it('needs a WhatsApp Business Account ID', function (): void {
    $client = WhatsApp::client('token', '106540352242922');

    expect(fn (): Templates => $client->templates())->toThrow(InvalidConfiguration::class, 'withBusinessAccountId');
});

it('lists templates from Meta\'s example response', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'data' => [
            [
                'name' => 'coupon_expiration_reminder_number_vars',
                'parameter_format' => 'POSITIONAL',
                'components' => [['type' => 'FOOTER', 'text' => 'Lucky Shrub Succulents']],
                'language' => 'en',
                'status' => 'APPROVED',
                'category' => 'MARKETING',
                'sub_category' => 'CUSTOM',
                'id' => '1304694804498707',
            ],
            ['name' => 'address_update', 'category' => 'UTILITY', 'status' => 'PENDING', 'id' => '1137051647947973'],
            ['name' => 'no_id'],
        ],
        'paging' => ['cursors' => ['before' => 'QVFIUb', 'after' => 'QVFIUa'], 'next' => 'https://graph.facebook.com/v23.0/10229...'],
    ])]);

    $page = $client->templates()->list(status: TemplateStatus::Approved, limit: 5, after: 'QVFIUz');

    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect((string) $graph->request()->getUri())->toStartWith(TEMPLATES_URL.'?')
        ->and($query)->toBe(['fields' => TemplateInfo::FIELDS, 'limit' => '5', 'after' => 'QVFIUz', 'status' => 'APPROVED'])
        ->and($page->items)->toHaveCount(2)
        ->and($page->hasMore)->toBeTrue()
        ->and($page->after)->toBe('QVFIUa')
        ->and($page->items[0]->id)->toBe('1304694804498707')
        ->and($page->items[0]->isApproved())->toBeTrue()
        ->and($page->items[0]->category())->toBe(TemplateCategory::Marketing)
        ->and($page->items[0]->parameterFormat)->toBe(ParameterFormat::Positional)
        ->and($page->items[0]->subCategory)->toBe('CUSTOM')
        ->and($page->items[0]->components)->toBe([['type' => 'FOOTER', 'text' => 'Lucky Shrub Succulents']])
        ->and($page->items[1]->status())->toBe(TemplateStatus::Pending);
});

it('filters by name and checks the page size', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['data' => []])]);

    $client->templates()->list(name: 'order_confirmation');
    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect($query['name'])->toBe('order_confirmation')
        ->and(fn () => $client->templates()->list(limit: 0))->toThrow(InvalidRequest::class);
});

it('retrieves a template and keeps unknown values readable', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'id' => '1252715608684590',
        'name' => 'order_confirmation',
        'status' => 'SOMETHING_NEW',
        'category' => 'UTILITY',
        'rejected_reason' => 'NONE',
        'quality_score' => ['score' => 'GREEN', 'date' => 1700000000],
        'message_send_ttl_seconds' => 3600,
        'last_updated_time' => '2024-01-02T03:04:05+0000',
    ])]);

    $template = $client->templates()->retrieve('1252715608684590');
    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/1252715608684590')
        ->and($query)->toBe(['fields' => TemplateInfo::FIELDS])
        ->and($template->status())->toBeNull()
        ->and($template->statusValue)->toBe('SOMETHING_NEW')
        ->and($template->rejectedReason)->toBeNull()
        ->and($template->qualityScore)->toBe('GREEN')
        ->and($template->timeToLive)->toBe(3600)
        ->and($template->updatedAt?->format(DATE_ATOM))->toBe('2024-01-02T03:04:05+00:00');
});

it('creates a template and reads Meta\'s answer', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['id' => '572279198452421', 'status' => 'PENDING', 'category' => 'MARKETING'])]);

    $template = TemplateDefinition::marketing('test_template', 'en_US')->body(Body::text('Hello'));
    $created = $client->templates()->create($template);

    expect($graph->request()->getMethod())->toBe('POST')
        ->and((string) $graph->request()->getUri())->toBe(TEMPLATES_URL)
        ->and($graph->body())->toBe($template->toArray())
        ->and($created->id)->toBe('572279198452421')
        ->and($created->status())->toBe(TemplateStatus::Pending)
        ->and($created->category())->toBe(TemplateCategory::Marketing);
});

it('edits a template by ID', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true])]);

    $client->templates()->update('1252715608684590', TemplateUpdate::make()->category(TemplateCategory::Marketing));

    expect($graph->request()->getMethod())->toBe('POST')
        ->and($graph->request()->getUri()->getPath())->toBe('/v27.0/1252715608684590')
        ->and($graph->body())->toBe(['category' => 'MARKETING']);
});

it('deletes templates by name, by ID and in bulk as Meta documents', function (Closure $delete, string $query): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true])]);

    $delete($client->templates());

    expect($graph->request()->getMethod())->toBe('DELETE')
        ->and($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398/message_templates')
        ->and(urldecode($graph->request()->getUri()->getQuery()))->toBe($query);
})->with([
    'by name' => [fn ($templates) => $templates->delete('order_confirmation'), 'name=order_confirmation'],
    'by ID' => [fn ($templates) => $templates->deleteById('1407680676729941', 'order_confirmation'), 'hsm_id=1407680676729941&name=order_confirmation'],
    'in bulk' => [fn ($templates) => $templates->deleteMany('1387372356726668', '1304694804498707'), 'hsm_ids=[1387372356726668,1304694804498707]'],
]);

it('refuses bulk deletes Meta would reject', function (): void {
    [$client] = fakeGraph([]);

    expect(fn () => $client->templates()->deleteMany())->toThrow(InvalidRequest::class)
        ->and(fn () => $client->templates()->deleteMany(...array_map(strval(...), range(1, 101))))->toThrow(InvalidRequest::class)
        ->and(fn () => $client->templates()->deleteMany('abc'))->toThrow(InvalidRequest::class, 'not numeric')
        ->and(fn () => $client->templates()->delete(' '))->toThrow(InvalidRequest::class);
});

it('fakes the template lifecycle', function (): void {
    $fake = new ClientFake;
    $definition = TemplateDefinition::utility('order_update', 'en_US')->body(Body::text('Your order shipped'));

    $created = $fake->templates()->create($definition);
    $fake->templates()->create(TemplateDefinition::utility('order_update', 'es')->body(Body::text('Enviado')));

    expect($created->status())->toBe(TemplateStatus::Pending)
        ->and($fake->templates()->list(status: TemplateStatus::Approved)->items)->toBe([]);

    $fake->templates()->setStatus($created->id, TemplateStatus::Approved);
    $fake->templates()->update($created->id, TemplateUpdate::make()->timeToLive(600));

    $retrieved = $fake->templates()->retrieve($created->id);

    expect($retrieved->isApproved())->toBeTrue()
        ->and($retrieved->timeToLive)->toBe(600)
        ->and($fake->templates()->list(name: 'order_update')->items)->toHaveCount(2);

    $fake->templates()->delete('order_update');

    expect($fake->templates()->list()->items)->toBe([])
        ->and(fn (): TemplateInfo => $fake->templates()->retrieve($created->id))->toThrow(GraphException::class)
        ->and(fn (): TemplateCreation => $fake->templates()->create(TemplateDefinition::utility('x', 'en')))->toThrow(InvalidRequest::class);
});

it('fakes deletes by ID and all-or-nothing bulk deletes', function (): void {
    $fake = new ClientFake;
    $first = $fake->templates()->create(TemplateDefinition::utility('a', 'en')->body(Body::text('A')));
    $second = $fake->templates()->create(TemplateDefinition::utility('b', 'en')->body(Body::text('B')));

    expect(fn () => $fake->templates()->deleteMany($first->id, '999'))->toThrow(GraphException::class)
        ->and($fake->templates()->list()->items)->toHaveCount(2);

    expect(fn () => $fake->templates()->deleteById($first->id, 'b'))->toThrow(GraphException::class);

    $fake->templates()->deleteById($first->id, 'a');
    $fake->templates()->deleteMany($second->id);

    expect($fake->templates()->list()->items)->toBe([]);
});

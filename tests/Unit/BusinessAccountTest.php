<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\BusinessAccounts\CampaignScheduleStatus;
use KeruStudio\WhatsAppCloudApi\BusinessAccounts\ReviewStatus;
use KeruStudio\WhatsAppCloudApi\BusinessAccounts\ScheduledCampaign;
use KeruStudio\WhatsAppCloudApi\BusinessAccounts\VerificationStatus;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\Activity;
use KeruStudio\WhatsAppCloudApi\Responses\WelcomeSequences\WelcomeSequenceInfo;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;
use KeruStudio\WhatsAppCloudApi\WelcomeSequences\WelcomeSequence;
use KeruStudio\WhatsAppCloudApi\WhatsApp;

function welcome(): WelcomeSequence
{
    return WelcomeSequence::make()
        ->text('This is a welcome message authored in a 3P tool')
        ->prefilledMessage('Hello! Can I get more info on this!')
        ->quickReplies('Quick reply 1', 'Quick reply 2', 'Quick reply 3');
}

function campaign(): ScheduledCampaign
{
    return new ScheduledCampaign('Weekend sale', 'Saturday launch', '1234567890', '9876543210', '106540352242922', new DateTimeImmutable('2026-12-12 09:00:00 UTC'));
}

it('reads the business account as Meta\'s guide shows it', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'name' => 'Lucky Shrub',
        'status' => 'ACTIVE',
        'currency' => 'USD',
        'country' => 'US',
        'business_verification_status' => 'verified',
        'account_review_status' => 'APPROVED',
        'timezone_id' => '1',
        'id' => '102290129340398',
    ])]);

    $account = $client->businessAccount()->retrieve();

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398')
        ->and(explode(',', $graph->query()['fields']))->toContain('currency', 'account_review_status', 'business_verification_status', 'message_template_namespace')
        ->and($account->name)->toBe('Lucky Shrub')
        ->and($account->currency)->toBe('USD')
        ->and($account->timezoneId)->toBe('1')
        ->and($account->reviewStatus())->toBe(ReviewStatus::Approved)
        ->and($account->verificationStatus())->toBe(VerificationStatus::Verified)
        ->and($account->isApproved())->toBeTrue()
        ->and($account->isBusinessVerified())->toBeTrue()
        ->and($account->raw['status'])->toBe('ACTIVE');
});

it('renames the business account and changes its time zone', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true]), graphJson(['success' => true])]);

    $client->businessAccount()->update(name: 'Lucky Shrub Gardens');
    $client->businessAccount()->update(timezoneId: '42');

    expect($graph->body())->toBe(['name' => 'Lucky Shrub Gardens'])
        ->and($graph->body(1))->toBe(['timezone_id' => '42'])
        ->and(fn () => $client->businessAccount()->update())->toThrow(InvalidRequest::class, 'changes nothing');
});

it('needs a business account ID for account features', function (Closure $resource): void {
    $client = WhatsApp::client('token', '106540352242922');

    expect(fn () => $resource($client))->toThrow(InvalidConfiguration::class);
})->with([
    'business account' => [fn ($client) => $client->businessAccount()],
    'welcome sequences' => [fn ($client) => $client->welcomeSequences()],
]);

it('manages the app\'s webhook subscription and the account\'s callback override', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['success' => true]),
        graphJson(['success' => true]),
        graphJson(['data' => [[
            'whatsapp_business_api_data' => ['id' => '670843887433847', 'link' => 'https://www.facebook.com/games/?app_id=67084', 'name' => 'Lucky Shrub'],
            'override_callback_uri' => 'https://my-waba-alternate-callback.com/webhook',
        ]]]),
        graphJson(['success' => true]),
    ]);
    $subscriptions = $client->businessAccount()->subscriptions();

    $subscriptions->subscribe();
    $subscriptions->overrideWebhook('https://my-waba-alternate-callback.com/webhook', 'myvoiceismypassport?');
    $apps = $subscriptions->list();
    $subscriptions->unsubscribe();

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398/subscribed_apps')
        ->and((string) $graph->request()->getBody())->toBe('')
        ->and($graph->body(1))->toBe(['override_callback_uri' => 'https://my-waba-alternate-callback.com/webhook', 'verify_token' => 'myvoiceismypassport?'])
        ->and($apps)->toHaveCount(1)
        ->and($apps[0]->appId)->toBe('670843887433847')
        ->and($apps[0]->name)->toBe('Lucky Shrub')
        ->and($apps[0]->overrideCallbackUrl)->toBe('https://my-waba-alternate-callback.com/webhook')
        ->and($graph->request(3)->getMethod())->toBe('DELETE');
});

it('pages through the account\'s activity history', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'data' => [
            ['id' => '1', 'actor_id' => '2', 'actor_business_id' => '3', 'category' => 'MESSAGE_TEMPLATE', 'event_type' => 'MESSAGE_TEMPLATE_ADDED', 'timestamp' => 1733486400],
            ['id' => 'no event type'],
        ],
        'paging' => ['cursors' => ['before' => 'QVFI', 'after' => 'QVFJ']],
    ])]);

    $page = $client->businessAccount()->activities(limit: 100, after: 'QVFH');

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398/activities')
        ->and($graph->query())->toBe(['fields' => Activity::FIELDS, 'limit' => '100', 'after' => 'QVFH'])
        ->and($page->items)->toHaveCount(1)
        ->and($page->items[0]->eventType)->toBe('MESSAGE_TEMPLATE_ADDED')
        ->and($page->items[0]->category)->toBe('MESSAGE_TEMPLATE')
        ->and($page->items[0]->actorBusinessId)->toBe('3')
        ->and($page->items[0]->occurredAt?->format('Y-m-d'))->toBe('2024-12-06')
        ->and($page->hasMore)->toBeFalse()
        ->and(fn () => $client->businessAccount()->activities(limit: 101))->toThrow(InvalidRequest::class, 'page size');
});

it('schedules template campaigns and lists them', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['id' => '555']),
        graphJson(['data' => [['id' => '555', 'name' => 'Weekend sale', 'description' => 'Saturday launch', 'delivery_time' => 1797066000, 'status' => 'SCHEDULED']]]),
    ]);

    $id = $client->businessAccount()->scheduleCampaign(campaign());
    $schedules = $client->businessAccount()->schedules();

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398/schedules')
        ->and($graph->body())->toBe([
            'name' => 'Weekend sale',
            'description' => 'Saturday launch',
            'hsm_id' => '1234567890',
            'audience_id' => '9876543210',
            'waba_cs_id' => '106540352242922',
            'delivery_time' => 1797066000,
        ])
        ->and($id)->toBe('555')
        ->and($schedules->items[0]->status())->toBe(CampaignScheduleStatus::Scheduled)
        ->and($schedules->items[0]->deliveryTime?->getTimestamp())->toBe(1797066000);
});

it('refuses campaigns without what Meta requires', function (): void {
    new ScheduledCampaign('Weekend sale', 'Saturday launch', '', '9876543210', '106540352242922', new DateTimeImmutable);
})->throws(InvalidRequest::class, 'template ID');

it('creates, changes, reads, lists and deletes welcome message sequences', function (): void {
    $stored = ['sequence_id' => '186473890', 'name' => 'Driver sign-up', 'welcome_message_sequence' => json_encode(welcome()->toArray()), 'is_used_in_ad' => true];
    [$client, $graph] = fakeGraph([
        graphJson(['sequence_id' => '186473890']),
        graphJson(['success' => true]),
        graphJson([$stored]),
        graphJson(['data' => [$stored, ['name' => 'no ID'], [...$stored, 'sequence_id' => '4362', 'welcome_message_sequence' => welcome()->toArray(), 'is_used_in_ad' => false]]]),
        graphJson(['success' => true]),
    ]);

    $id = $client->welcomeSequences()->create('Driver sign-up', welcome());
    $client->welcomeSequences()->update('186473890', name: 'Driver sign-up updated name');
    $sequence = $client->welcomeSequences()->retrieve('186473890');
    $sequences = $client->welcomeSequences()->list(limit: 5);
    $client->welcomeSequences()->delete('186473890');

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398/welcome_message_sequences')
        ->and($graph->body()['name'])->toBe('Driver sign-up')
        ->and(json_decode($graph->body()['welcome_message_sequence'], true))->toBe([
            'text' => 'This is a welcome message authored in a 3P tool',
            'autofill_message' => ['content' => 'Hello! Can I get more info on this!'],
            'ice_breakers' => [['title' => 'Quick reply 1'], ['title' => 'Quick reply 2'], ['title' => 'Quick reply 3']],
        ])
        ->and($id)->toBe('186473890')
        ->and($graph->body(1))->toBe(['sequence_id' => '186473890', 'name' => 'Driver sign-up updated name'])
        ->and($graph->query(2))->toBe(['sequence_id' => '186473890'])
        ->and($sequence->usedInAd)->toBeTrue()
        ->and($sequence->sequence)->toEqual(welcome())
        ->and($graph->query(3))->toBe(['limit' => '5'])
        ->and($sequences)->toHaveCount(2)
        ->and($sequences[1]->sequence)->toEqual(welcome())
        ->and($graph->request(4)->getMethod())->toBe('DELETE')
        ->and($graph->query(4))->toBe(['sequence_id' => '186473890']);
});

it('refuses welcome sequence requests that carry nothing', function (Closure $request, string $message): void {
    expect(fn () => $request((new ClientFake)->welcomeSequences()))->toThrow(InvalidRequest::class, $message);
})->with([
    'empty sequence' => [fn ($sequences) => $sequences->create('Driver sign-up', WelcomeSequence::make()), 'welcome message sequence'],
    'no name' => [fn ($sequences) => $sequences->create(' ', welcome()), 'welcome sequence name'],
    'update of nothing' => [fn ($sequences) => $sequences->update('1'), 'changes nothing'],
    'empty quick reply' => [fn (): WelcomeSequence => welcome()->quickReplies('Book', ''), 'quick reply'],
]);

it('keeps sequences in the fake and protects those used in ads', function (): void {
    $sequences = (new ClientFake)->welcomeSequences();
    $id = $sequences->create('Ad: weekend', WelcomeSequence::make()->text('Hi! 👋')->quickReplies('Book a table', 'See the menu'));

    $sequences->update($id, sequence: WelcomeSequence::make()->text('Hello!'));
    $sequences->useInAd($id);

    expect($sequences->retrieve($id)->sequence?->text)->toBe('Hello!')
        ->and($sequences->list())->toHaveCount(1)
        ->and(fn () => $sequences->delete($id))->toThrow(GraphException::class, 'active ad')
        ->and(fn (): WelcomeSequenceInfo => $sequences->retrieve('unknown'))->toThrow(GraphException::class);

    try {
        $sequences->update($id, name: 'Renamed');
    } catch (GraphException $exception) {
        expect($exception->getCode())->toBe(4027012);
    }
});

it('keeps the business account in the fake', function (): void {
    $account = (new ClientFake)->businessAccount();

    $account->update(name: 'Lucky Shrub');
    $id = $account->scheduleCampaign(campaign());
    $account->withActivities(new Activity('1', 'ACCOUNT', 'ACCOUNT_VERIFIED', null));
    $account->subscriptions()->overrideWebhook('https://example.com/webhook', 'token');

    expect($account->retrieve()->name)->toBe('Lucky Shrub')
        ->and($account->retrieve()->isBusinessVerified())->toBeTrue()
        ->and($account->schedules()->items[0]->id)->toBe($id)
        ->and($account->schedules()->items[0]->status())->toBe(CampaignScheduleStatus::Scheduled)
        ->and($account->activities()->items[0]->eventType)->toBe('ACCOUNT_VERIFIED')
        ->and($account->subscriptions()->list()[0]->overrideCallbackUrl)->toBe('https://example.com/webhook');

    $account->subscriptions()->assertSubscribed('https://example.com/webhook');
    $account->subscriptions()->subscribe();
    $account->subscriptions()->assertSubscribed();
    $account->subscriptions()->unsubscribe();

    expect($account->subscriptions()->list())->toBe([]);
});

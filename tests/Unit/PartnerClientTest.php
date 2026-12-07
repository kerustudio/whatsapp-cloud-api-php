<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\MessageHistory\DeliveryStatus;
use KeruStudio\WhatsAppCloudApi\PartnerClient;
use KeruStudio\WhatsAppCloudApi\Partners\InvoiceCurrency;
use KeruStudio\WhatsAppCloudApi\Partners\MigrationStatus;
use KeruStudio\WhatsAppCloudApi\Partners\Signup\SignupEvent;
use KeruStudio\WhatsAppCloudApi\Partners\Signup\SignupEventType;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionPendingRequest;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionRole;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionStatus;
use KeruStudio\WhatsAppCloudApi\Partners\Task;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeVerificationStatus;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\ClientBusinesses;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\CreditLines;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\EmbeddedSignup;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\MessageHistory;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\Migrations;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\PartnerBusinessAccounts;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\PartnerPhoneNumbers;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\PreverifiedNumbers;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\Solutions;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\WhatsApp;

it('builds a partner client from the app, its secret and the business portfolio', function (): void {
    $partner = WhatsApp::partner('token', '530117429394781', '506914307656634', 'secret');

    expect($partner)->toBeInstanceOf(PartnerClient::class)
        ->and($partner->appId())->toBe('530117429394781')
        ->and($partner->businessId())->toBe('506914307656634');
});

it('needs the app ID, app secret or business portfolio for the features that use them', function (Closure $use, string $message): void {
    expect(fn () => $use(WhatsApp::factory()->withAccessToken('token')->makePartner()))->toThrow(InvalidConfiguration::class, $message);
})->with([
    'signup' => [fn (PartnerClient $partner): EmbeddedSignup => $partner->signup(), 'withAppId'],
    'solutions' => [fn (PartnerClient $partner): Solutions => $partner->solutions(), 'withAppId'],
    'migrations' => [fn (PartnerClient $partner): Migrations => $partner->migrations(), 'withAppId'],
    'client businesses' => [fn (PartnerClient $partner): ClientBusinesses => $partner->clientBusinesses(), 'withAppId'],
    'business accounts' => [fn (PartnerClient $partner): PartnerBusinessAccounts => $partner->businessAccounts(), 'withBusinessId'],
    'pre-verified numbers' => [fn (PartnerClient $partner): PreverifiedNumbers => $partner->preverifiedNumbers(), 'withBusinessId'],
    'credit lines' => [fn (PartnerClient $partner): CreditLines => $partner->creditLines(), 'withBusinessId'],
    'code exchange' => [fn (PartnerClient $partner): string => WhatsApp::partner('token', '1', '2')->signup()->exchangeCode('code'), 'withAppSecret'],
]);

it('refuses an empty business account or phone number ID', function (Closure $resource): void {
    expect(fn () => $resource(WhatsApp::partner('token', '1', '2')))->toThrow(InvalidRequest::class);
})->with([
    'phone numbers' => [fn (PartnerClient $partner): PartnerPhoneNumbers => $partner->phoneNumbers('')],
    'message history' => [fn (PartnerClient $partner): MessageHistory => $partner->messageHistory('')],
]);

it('refuses a partner client without an access token', function (): void {
    WhatsApp::factory()->withAppId('1')->makePartner();
})->throws(InvalidConfiguration::class, 'access token');

it('exchanges an Embedded Signup code for the customer\'s business token', function (): void {
    [$partner, $graph] = fakePartner([graphJson(['access_token' => 'EAAAN6tcBzAUBO', 'token_type' => 'bearer'])]);

    expect($partner->signup()->exchangeCode('AQBhlXsctMxJYbwbrpybxlo'))->toBe('EAAAN6tcBzAUBO')
        ->and($graph->request()->getMethod())->toBe('GET')
        ->and($graph->request()->getUri()->getPath())->toBe('/v27.0/oauth/access_token')
        ->and($graph->query())->toBe(['client_id' => '530117429394781', 'client_secret' => 'test-app-secret', 'code' => 'AQBhlXsctMxJYbwbrpybxlo']);
});

it('fails loudly when the code exchange returns no token', function (): void {
    [$partner] = fakePartner([graphJson(['token_type' => 'bearer'])]);

    $partner->signup()->exchangeCode('code');
})->throws(UnexpectedResponse::class, 'access token');

it('reads the business accounts a token was granted', function (): void {
    [$partner, $graph] = fakePartner([graphJson(['data' => [
        'app_id' => '670843887433847',
        'type' => 'SYSTEM_USER',
        'application' => 'JaspersMarket',
        'data_access_expires_at' => 1672092840,
        'expires_at' => 0,
        'is_valid' => true,
        'issued_at' => 1665317519,
        'scopes' => ['whatsapp_business_management', 'whatsapp_business_messaging', 'public_profile'],
        'granular_scopes' => [
            ['scope' => 'whatsapp_business_management', 'target_ids' => ['102289599326934', '101569239400667']],
            ['scope' => 'whatsapp_business_messaging', 'target_ids' => ['102289599326934']],
        ],
        'user_id' => '127034910092742',
    ]])]);

    $token = $partner->signup()->debugToken('EAAAN6tcBzAUBO');

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/debug_token')
        ->and($graph->query())->toBe(['input_token' => 'EAAAN6tcBzAUBO'])
        ->and($token->valid)->toBeTrue()
        ->and($token->appId)->toBe('670843887433847')
        ->and($token->type)->toBe('SYSTEM_USER')
        ->and($token->expiresAt)->toBeNull()
        ->and($token->scopes)->toContain('whatsapp_business_messaging')
        ->and($token->businessAccountIds())->toBe(['102289599326934', '101569239400667'])
        ->and($token->granularScopes['whatsapp_business_messaging'])->toBe(['102289599326934']);
});

it('reads Embedded Signup\'s session messages', function (array|string $message, SignupEventType $type, bool $finished): void {
    $event = SignupEvent::from($message);

    expect($event?->type)->toBe($type)
        ->and($event?->isFinished())->toBe($finished);
})->with([
    'finished' => [['data' => ['phone_number_id' => '106540352242922', 'waba_id' => '102290129340398', 'business_id' => '506914307656634'], 'type' => 'WA_EMBEDDED_SIGNUP', 'event' => 'FINISH'], SignupEventType::Finish, true],
    'as JSON' => [json_encode(['data' => ['waba_id' => '1'], 'type' => 'WA_EMBEDDED_SIGNUP', 'event' => 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING']), SignupEventType::FinishWhatsAppBusinessAppOnboarding, true],
    'cancelled' => [['data' => ['current_step' => 'PHONE_NUMBER_SETUP'], 'type' => 'WA_EMBEDDED_SIGNUP', 'event' => 'CANCEL'], SignupEventType::Cancel, false],
    'failed' => [['data' => ['error_message' => 'Something went wrong', 'error_code' => 524126, 'session_id' => 'f34b51dab5e0498', 'timestamp' => '1689187244'], 'type' => 'WA_EMBEDDED_SIGNUP', 'event' => 'ERROR'], SignupEventType::Error, false],
]);

it('keeps what each session message carries', function (): void {
    $finished = SignupEvent::from(['data' => ['phone_number_id' => '106540352242922', 'waba_id' => '102290129340398', 'business_id' => '506914307656634', 'waba_ids' => ['102290129340398']], 'type' => 'WA_EMBEDDED_SIGNUP', 'event' => 'FINISH']);
    $failed = SignupEvent::from(['data' => ['error_message' => 'Something went wrong', 'error_code' => 524126, 'session_id' => 'f34b51dab5e0498'], 'type' => 'WA_EMBEDDED_SIGNUP', 'event' => 'ERROR']);
    $cancelled = SignupEvent::from(['data' => ['current_step' => 'PHONE_NUMBER_SETUP'], 'type' => 'WA_EMBEDDED_SIGNUP', 'event' => 'CANCEL']);

    expect($finished?->phoneNumberId)->toBe('106540352242922')
        ->and($finished?->businessAccountId)->toBe('102290129340398')
        ->and($finished?->businessId)->toBe('506914307656634')
        ->and($finished?->businessAccountIds)->toBe(['102290129340398'])
        ->and($failed?->errorMessage)->toBe('Something went wrong')
        ->and($failed?->errorCode)->toBe('524126')
        ->and($failed?->sessionId)->toBe('f34b51dab5e0498')
        ->and($cancelled?->currentStep)->toBe('PHONE_NUMBER_SETUP');
});

it('ignores messages that are not Embedded Signup\'s', function (array|string $message): void {
    expect(SignupEvent::from($message))->toBeNull();
})->with([
    'another type' => [['type' => 'OTHER', 'event' => 'FINISH']],
    'an unknown event' => [['type' => 'WA_EMBEDDED_SIGNUP', 'event' => 'PAUSE']],
    'not JSON' => ['{oops'],
    'a JSON list' => ['[1, 2]'],
    'a JSON string' => ['"FINISH"'],
]);

it('lists owned and client business accounts', function (string $method, string $edge): void {
    [$partner, $graph] = fakePartner([graphJson([
        'data' => [
            ['id' => '102290129340398', 'name' => 'Cool New Customer 2', 'timezone_id' => '7', 'business_type' => 'ent', 'message_template_namespace' => 'c8f5f1c3_b5a5_4b5d'],
            ['id' => '112077945305052', 'name' => 'Cool New Customer 1', 'timezone_id' => '7'],
        ],
        'paging' => ['cursors' => ['before' => 'QVFIUl9', 'after' => 'QVFIUlA'], 'next' => 'https://graph.facebook.com/next'],
    ])]);

    $page = $partner->businessAccounts()->{$method}(limit: 50);

    expect($graph->request()->getUri()->getPath())->toBe("/v27.0/506914307656634/{$edge}")
        ->and($graph->query()['limit'])->toBe('50')
        ->and($graph->query()['fields'])->toContain('message_template_namespace')
        ->and($page->items)->toHaveCount(2)
        ->and($page->items[0]->name)->toBe('Cool New Customer 2')
        ->and($page->items[0]->messageTemplateNamespace)->toBe('c8f5f1c3_b5a5_4b5d')
        ->and($page->after)->toBe('QVFIUlA')
        ->and($page->hasMore)->toBeTrue();
})->with([
    'owned' => ['owned', 'owned_whatsapp_business_accounts'],
    'clients' => ['clients', 'client_whatsapp_business_accounts'],
]);

it('assigns, lists and removes a business account\'s users', function (): void {
    [$partner, $graph] = fakePartner([
        graphJson(['success' => true]),
        graphJson(['data' => [['id' => '127034910092742', 'name' => 'Lucky Shrub System User', 'tasks' => ['MANAGE', 'DEVELOP', 'SOMETHING_NEW'], 'user_type' => 'SYSTEM_USER']]]),
        graphJson(['success' => true]),
        graphJson(['data' => [['id' => '127034910092742', 'name' => 'Lucky Shrub System User', 'role' => 'ADMIN']]]),
    ]);

    $accounts = $partner->businessAccounts();
    $accounts->assignUser('102290129340398', '127034910092742', Task::Manage, Task::Develop, Task::Manage);
    $user = $accounts->assignedUsers('102290129340398')->items[0];
    $accounts->removeUser('102290129340398', '127034910092742');
    $systemUsers = $accounts->systemUsers('102290129340398');

    expect($graph->request(0)->getMethod())->toBe('POST')
        ->and($graph->request(0)->getUri()->getPath())->toBe('/v27.0/102290129340398/assigned_users')
        ->and($graph->query(0))->toBe(['user' => '127034910092742', 'tasks' => '["MANAGE","DEVELOP"]'])
        ->and($graph->query(1)['business'])->toBe('506914307656634')
        ->and($user->tasks())->toBe([Task::Manage, Task::Develop])
        ->and($user->taskValues)->toContain('SOMETHING_NEW')
        ->and($user->userType)->toBe('SYSTEM_USER')
        ->and($graph->request(2)->getMethod())->toBe('DELETE')
        ->and($graph->query(2))->toBe(['user' => '127034910092742'])
        ->and($graph->request(3)->getUri()->getPath())->toBe('/v27.0/102290129340398/system_users')
        ->and($systemUsers[0]->role)->toBe('ADMIN');
});

it('refuses to assign a user no tasks', function (): void {
    [$partner] = fakePartner([]);

    $partner->businessAccounts()->assignUser('102290129340398', '127034910092742');
})->throws(InvalidRequest::class, 'tasks');

it('adds a phone number to a customer\'s business account', function (): void {
    [$partner, $graph] = fakePartner([graphJson(['id' => '106540352242922'])]);

    expect($partner->phoneNumbers('102290129340398')->add('256', '772123456', 'Kololo Kitchen'))->toBe('106540352242922')
        ->and($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398/phone_numbers')
        ->and($graph->body())->toBe(['cc' => '256', 'phone_number' => '772123456', 'verified_name' => 'Kololo Kitchen']);
});

it('refuses phone numbers that are not digits', function (string $countryCode, string $phoneNumber, string $message): void {
    [$partner] = fakePartner([]);

    expect(fn (): string => $partner->phoneNumbers('102290129340398')->add($countryCode, $phoneNumber, 'Kololo Kitchen'))
        ->toThrow(InvalidRequest::class, $message);
})->with([
    'calling code with a plus' => ['+256', '772123456', 'country calling code'],
    'calling code too long' => ['2560', '772123456', 'country calling code'],
    'number with spaces' => ['256', '772 123 456', 'phone number'],
    'number too short' => ['256', '772', 'phone number'],
]);

it('manages the pool of pre-verified numbers', function (): void {
    [$partner, $graph] = fakePartner([
        graphJson(['id' => '106540352242922']),
        graphJson(['success' => true]),
        graphJson(['success' => true]),
        graphJson([
            'data' => [[
                'id' => '106540352242922',
                'phone_number' => '+1 631-555-1000',
                'code_verification_status' => 'VERIFIED',
                'code_verification_time' => '2026-11-01T10:00:00+0000',
                'verification_expiry_time' => '2027-01-30T10:00:00+0000',
                'owner_business' => ['id' => '506914307656634', 'name' => 'Lucky Shrub'],
            ]],
            'paging' => ['cursors' => ['before' => 'b', 'after' => 'a']],
        ]),
        graphJson(['success' => true]),
    ]);

    $pool = $partner->preverifiedNumbers();
    $id = $pool->add('+1 (631) 555-1000');
    $pool->requestCode($id, CodeMethod::Sms, 'en_US');
    $pool->verifyCode($id, '123456');
    $number = $pool->list(CodeVerificationStatus::Verified, limit: 10)->items[0];
    $pool->delete($id);

    expect($graph->request(0)->getUri()->getPath())->toBe('/v27.0/506914307656634/add_phone_numbers')
        ->and($graph->body(0))->toBe(['phone_number' => '+1 (631) 555-1000'])
        ->and($graph->request(1)->getUri()->getPath())->toBe('/v27.0/106540352242922/request_code')
        ->and($graph->query(1))->toBe(['code_method' => 'SMS', 'language' => 'en_US'])
        ->and($graph->body(2))->toBe(['code' => '123456'])
        ->and($graph->query(3)['code_verification_status'])->toBe('VERIFIED')
        ->and($number->status())->toBe(CodeVerificationStatus::Verified)
        ->and($number->expiresAt?->format('Y-m-d'))->toBe('2027-01-30')
        ->and($number->owner?->name)->toBe('Lucky Shrub')
        ->and($graph->request(4)->getMethod())->toBe('DELETE')
        ->and($graph->request(4)->getUri()->getPath())->toBe('/v27.0/106540352242922');
});

it('shares pre-verified numbers with partners', function (): void {
    [$partner, $graph] = fakePartner([
        graphJson(['success' => true]),
        graphJson(['data' => [['id' => '520744086200222', 'name' => 'Jaspers Market']]]),
        graphJson(['success' => true]),
    ]);

    $pool = $partner->preverifiedNumbers();
    $pool->share('106540352242922', '520744086200222');
    $partners = $pool->partners('106540352242922');
    $pool->unshare('106540352242922', '520744086200222');

    expect($graph->request(0)->getUri()->getPath())->toBe('/v27.0/506914307656634/share_preverified_numbers')
        ->and($graph->query(0))->toBe(['partner_business_id' => '520744086200222', 'preverified_id' => '106540352242922'])
        ->and($graph->request(1)->getUri()->getPath())->toBe('/v27.0/106540352242922/partners')
        ->and($partners->items[0]->name)->toBe('Jaspers Market')
        ->and($graph->request(2)->getMethod())->toBe('DELETE')
        ->and($graph->query(2))->toBe(['partner_business_id' => '520744086200222', 'preverified_id' => '106540352242922']);
});

it('creates a multi-partner solution', function (): void {
    [$partner, $graph] = fakePartner([graphJson(['solution_id' => '795033096057724'])]);

    $id = $partner->solutions()->create('Social OVD with Lucky Shrub', '21202248997039', [Task::Messaging], [Task::Messaging]);

    expect($id)->toBe('795033096057724')
        ->and($graph->request()->getUri()->getPath())->toBe('/v27.0/530117429394781/whatsapp_business_solution')
        ->and($graph->body())->toBe([
            'solution_name' => 'Social OVD with Lucky Shrub',
            'partner_app_id' => '21202248997039',
            'owner_permissions' => ['MESSAGING'],
            'partner_permissions' => ['MESSAGING'],
        ]);
});

it('refuses solutions Meta would', function (string $name, array $permissions, string $message): void {
    [$partner] = fakePartner([]);

    expect(fn (): string => $partner->solutions()->create($name, '21202248997039', $permissions))->toThrow(InvalidRequest::class, $message);
})->with([
    'name too short' => ['L', [], 'at least 2'],
    'name too long' => [str_repeat('L', 76), [], 'at most 75'],
    'a permission that is not configurable' => ['Lucky Shrub', [Task::Manage], 'Only MESSAGING'],
]);

it('reads a solution with its partners, as Meta\'s guide shows it', function (): void {
    [$partner, $graph] = fakePartner([graphJson([
        'name' => 'Social OVD with Lucky Shrub',
        'status' => 'ACTIVE',
        'status_for_pending_request' => 'PENDING_DEACTIVATION',
        'owner_permissions' => ['MANAGE', 'DEVELOP', 'MESSAGING'],
        'partners' => ['data' => [[
            'partner_permissions' => ['MANAGE', 'VIEW_INSIGHTS'],
            'partner_app' => ['link' => 'https://www.facebook.com/games/?app_id=21202248997039', 'name' => 'Lucky Shrub', 'id' => '21202248997039'],
            'id' => '795033099391057',
        ]]],
        'id' => '795033096057724',
    ])]);

    $solution = $partner->solutions()->retrieve('795033096057724');

    expect($graph->query()['fields'])->toContain('partners{partner_permissions,partner_app}')
        ->and($solution->status())->toBe(SolutionStatus::Active)
        ->and($solution->pendingRequest())->toBe(SolutionPendingRequest::PendingDeactivation)
        ->and($solution->ownerPermissions)->toContain('MESSAGING')
        ->and($solution->partners[0]->appId)->toBe('21202248997039')
        ->and($solution->partners[0]->appName)->toBe('Lucky Shrub')
        ->and($solution->partners[0]->permissions)->toBe(['MANAGE', 'VIEW_INSIGHTS']);
});

it('answers solutions and their deactivation requests', function (string $method, string $edge): void {
    [$partner, $graph] = fakePartner([graphJson(['success' => true])]);

    $partner->solutions()->{$method}('795033096057724');

    expect($graph->request()->getMethod())->toBe('POST')
        ->and($graph->request()->getUri()->getPath())->toBe("/v27.0/795033096057724/{$edge}");
})->with([
    ['accept', 'accept'],
    ['reject', 'reject'],
    ['requestDeactivation', 'send_deactivation_request'],
    ['acceptDeactivation', 'accept_deactivation_request'],
    ['rejectDeactivation', 'reject_deactivation_request'],
]);

it('lists solutions by role and by business account', function (): void {
    [$partner, $graph] = fakePartner([
        graphJson(['data' => [['id' => '795033096057724', 'name' => 'Social OVD', 'status' => 'INITIATED', 'status_for_pending_request' => 'PENDING_ACTIVATION']]]),
        graphJson(['data' => [['id' => '795033096057724', 'name' => 'Social OVD', 'status' => 'ACTIVE']]]),
    ]);

    $owned = $partner->solutions()->list(SolutionRole::Owner);
    $forAccount = $partner->solutions()->forBusinessAccount('102290129340398');

    expect($graph->request(0)->getUri()->getPath())->toBe('/v27.0/530117429394781/whatsapp_business_solutions')
        ->and($graph->query(0)['role'])->toBe('OWNER')
        ->and($owned->items[0]->pendingRequest())->toBe(SolutionPendingRequest::PendingActivation)
        ->and($graph->request(1)->getUri()->getPath())->toBe('/v27.0/102290129340398/solutions')
        ->and($forAccount->items[0]->status())->toBe(SolutionStatus::Active);
});

it('reads a solution\'s token for a customer business, in either of Meta\'s shapes', function (array $response): void {
    [$partner, $graph] = fakePartner([graphJson($response)]);

    $token = $partner->solutions()->accessToken('795033096057724', '506914307656634');

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/795033096057724/access_token')
        ->and($graph->query())->toBe(['business_id' => '506914307656634'])
        ->and($token->accessToken)->toBe('EAAJB...');
})->with([
    'flat' => [['access_token' => 'EAAJB...', 'expires_at' => 1797066000]],
    'in a data list' => [['data' => [['access_token' => 'EAAJB...']]]],
]);

it('requests migrations onto a solution and off one', function (): void {
    [$partner, $graph] = fakePartner([
        graphJson(['id' => '1234567890']),
        graphJson(['id' => '1234567891']),
        graphJson([
            'solution' => ['name' => 'Social OVD', 'status' => 'ACTIVE', 'id' => '795033096057724'],
            'status' => 'IN_PROGRESS',
            'destination_waba' => ['id' => '102290129340398', 'name' => 'Lucky Shrub', 'business_type' => 'ent'],
            'id' => '1234567890',
        ]),
    ]);

    $migrations = $partner->migrations();

    expect($migrations->toSolution('102290129340398', '795033096057724'))->toBe('1234567890')
        ->and($migrations->toApp('102290129340398'))->toBe('1234567891')
        ->and($graph->request(0)->getUri()->getPath())->toBe('/v27.0/102290129340398/set_solution_migration_intent')
        ->and($graph->body(0))->toBe(['solution_id' => '795033096057724'])
        ->and($graph->body(1))->toBe(['app_id' => '530117429394781']);

    $intent = $migrations->retrieve('1234567890');

    expect($intent->status())->toBe(MigrationStatus::InProgress)
        ->and($intent->solutionId)->toBe('795033096057724')
        ->and($intent->destinationBusinessAccountId)->toBe('102290129340398');
});

it('shares, reads and revokes lines of credit', function (): void {
    [$partner, $graph] = fakePartner([
        graphJson(['data' => [['id' => '1972385232742146', 'legal_entity_name' => 'Lucky Shrub Partners']]]),
        graphJson(['allocation_config_id' => '58501441721238', 'waba_id' => '102290129340398']),
        graphJson(['data' => [['id' => '58501441721238', 'receiving_business' => ['id' => '506914307656634', 'name' => 'Customer']]]]),
        graphJson(['success' => true]),
        graphJson(['receiving_business' => ['id' => '506914307656634'], 'request_status' => 'DELETED', 'id' => '58501441721238']),
    ]);

    $credit = $partner->creditLines();
    $line = $credit->list()->items[0];
    $allocation = $credit->shareAndAttach($line->id, '102290129340398', InvoiceCurrency::Usd);
    $allocations = $credit->allocations($line->id, '506914307656634');
    $credit->revoke($allocation->id);
    $revoked = $credit->allocation($allocation->id);

    expect($graph->request(0)->getUri()->getPath())->toBe('/v27.0/506914307656634/extendedcredits')
        ->and($line->legalEntityName)->toBe('Lucky Shrub Partners')
        ->and($graph->request(1)->getUri()->getPath())->toBe('/v27.0/1972385232742146/whatsapp_credit_sharing_and_attach')
        ->and($graph->query(1))->toBe(['waba_currency' => 'USD', 'waba_id' => '102290129340398'])
        ->and($allocation->id)->toBe('58501441721238')
        ->and($allocation->businessAccountId)->toBe('102290129340398')
        ->and($graph->request(2)->getUri()->getPath())->toBe('/v27.0/1972385232742146/owning_credit_allocation_configs')
        ->and($graph->query(2)['receiving_business_id'])->toBe('506914307656634')
        ->and($allocations[0]->receivingBusiness?->name)->toBe('Customer')
        ->and($graph->request(3)->getMethod())->toBe('DELETE')
        ->and($revoked->requestStatus)->toBe('DELETED');
});

it('lists connected client businesses and onboards them to Marketing Messages Lite', function (): void {
    [$partner, $graph] = fakePartner([
        graphJson(['data' => [['id' => '506914307656634', 'name' => 'Lucky Shrub']]]),
        graphJson(['request_id' => '893436979557695']),
        graphJson(['request_id' => '893436979557696']),
    ]);

    $businesses = $partner->clientBusinesses();

    expect($businesses->list()->items[0]->name)->toBe('Lucky Shrub')
        ->and($graph->request(0)->getUri()->getPath())->toBe('/v27.0/530117429394781/connected_client_businesses')
        ->and($businesses->onboardToMarketingMessagesLite('506914307656634', '795033096057724'))->toBe('893436979557695')
        ->and($graph->request(1)->getUri()->getPath())->toBe('/v27.0/506914307656634/onboard_partners_to_mm_lite')
        ->and($graph->body(1))->toBe(['solution_id' => '795033096057724'])
        ->and($businesses->onboardToMarketingMessagesLite('506914307656634'))->toBe('893436979557696')
        ->and((string) $graph->request(2)->getBody())->toBe('');
});

it('reads a phone number\'s message history, as Meta\'s reference shows it', function (): void {
    [$partner, $graph] = fakePartner([graphJson([
        'data' => [[
            'id' => '1234567890123456',
            'message_id' => 'wamid.HBgLMTY0NzM3Nzc3NzUVAgARGBI5QTNEQTA2RjdGMEY4RTRGAA==',
            'events' => ['data' => [
                ['id' => '2345678901234567', 'delivery_status' => 'SENT', 'timestamp' => 1640995200, 'webhook_update_state' => 'DELIVERED', 'application' => ['id' => '9876543210987654'], 'webhook_uri' => 'https://example.com/webhook'],
                ['id' => '3456789012345678', 'delivery_status' => 'DELIVERED', 'timestamp' => 1640995260],
            ]],
        ]],
        'paging' => ['cursors' => ['after' => 'MTAxNTExOTQ1MjAwNzI5NDE=', 'before' => 'MAZDZD'], 'next' => 'https://graph.facebook.com/next'],
    ])]);

    $entry = $partner->messageHistory('106540352242922')->list('wamid.HBgLMTY0NzM3Nzc3NzUVAgARGBI5QTNEQTA2RjdGMEY4RTRGAA==')->items[0];

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/106540352242922/message_history')
        ->and($graph->query()['message_id'])->toBe('wamid.HBgLMTY0NzM3Nzc3NzUVAgARGBI5QTNEQTA2RjdGMEY4RTRGAA==')
        ->and($entry->events)->toHaveCount(2)
        ->and($entry->events[0]->deliveryStatus())->toBe(DeliveryStatus::Sent)
        ->and($entry->events[0]->occurredAt?->getTimestamp())->toBe(1640995200)
        ->and($entry->events[0]->applicationId)->toBe('9876543210987654')
        ->and($entry->events[0]->webhookUrl)->toBe('https://example.com/webhook')
        ->and($entry->events[1]->deliveryStatus())->toBe(DeliveryStatus::Delivered);
});

it('reads a message\'s history events, as the events edge returns them', function (): void {
    [$partner, $graph] = fakePartner([graphJson([
        'data' => [['cursor' => 'c1', 'node' => ['id' => '2345678901234567', 'delivery_status' => 'ERROR', 'occurrence_timestamp' => 1640995200, 'error_description' => 'Webhook delivery failed', 'webhook_update_state' => 'ERROR']]],
    ])]);

    $event = $partner->messageHistory('106540352242922')->events('1234567890123456', DeliveryStatus::Error)->items[0];

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/1234567890123456/events')
        ->and($graph->query()['delivery_status'])->toBe('ERROR')
        ->and($graph->query()['fields'])->toStartWith('node{')
        ->and($event->deliveryStatus())->toBe(DeliveryStatus::Error)
        ->and($event->errorDescription)->toBe('Webhook delivery failed')
        ->and($event->webhookUpdateState)->toBe('ERROR');
});

it('refuses page sizes past Meta\'s 100', function (Closure $list): void {
    [$partner] = fakePartner([]);

    expect(fn () => $list($partner))->toThrow(InvalidRequest::class, 'page size');
})->with([
    'owned accounts' => [fn (PartnerClient $partner): Page => $partner->businessAccounts()->owned(limit: 101)],
    'pre-verified numbers' => [fn (PartnerClient $partner): Page => $partner->preverifiedNumbers()->list(limit: 101)],
    'solutions' => [fn (PartnerClient $partner): Page => $partner->solutions()->list(limit: 101)],
    'credit lines' => [fn (PartnerClient $partner): Page => $partner->creditLines()->list(limit: 101)],
    'client businesses' => [fn (PartnerClient $partner): Page => $partner->clientBusinesses()->list(limit: 101)],
    'message history' => [fn (PartnerClient $partner): Page => $partner->messageHistory('1')->list(limit: 101)],
]);

<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\BusinessProfileUpdate;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\BusinessVertical;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\Command;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\ConversationalAutomation;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\PhoneNumberStatus;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\QualityRating;
use KeruStudio\WhatsAppCloudApi\Resources\PhoneNumbers;
use KeruStudio\WhatsAppCloudApi\Responses\Health\HealthLevel;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\BusinessProfileInfo;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;
use KeruStudio\WhatsAppCloudApi\WhatsApp;

it('lists the account\'s phone numbers', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['data' => [[
        'id' => '106540352242922',
        'display_phone_number' => '+1 555-005-1310',
        'verified_name' => 'Lucky Shrub',
        'status' => 'CONNECTED',
        'quality_rating' => 'GREEN',
        'code_verification_status' => 'VERIFIED',
        'messaging_limit_tier' => 'TIER_1K',
        'is_official_business_account' => true,
    ], ['verified_name' => 'no id']]])]);

    $page = $client->phoneNumbers()->list(limit: 100);
    parse_str($graph->request()->getUri()->getQuery(), $query);
    $number = $page->items[0];

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/102290129340398/phone_numbers')
        ->and($query)->toBe(['fields' => PhoneNumberInfo::FIELDS, 'limit' => '100'])
        ->and($page->items)->toHaveCount(1)
        ->and($number->status())->toBe(PhoneNumberStatus::Connected)
        ->and($number->isConnected())->toBeTrue()
        ->and($number->isVerified())->toBeTrue()
        ->and($number->quality())->toBe(QualityRating::Green)
        ->and($number->messagingLimitTier)->toBe('TIER_1K')
        ->and($number->isOfficialBusinessAccount)->toBeTrue()
        ->and(fn () => $client->phoneNumbers()->list(limit: 101))->toThrow(InvalidRequest::class)
        ->and(fn (): PhoneNumbers => WhatsApp::client('token', '1')->phoneNumbers())->toThrow(InvalidConfiguration::class);
});

it('reads the number\'s status and keeps values Meta adds', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['status' => 'NEW_STATE', 'quality_rating' => 'NA', 'id' => '106540352242922'])]);

    $number = $client->phoneNumber()->retrieve();

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/106540352242922')
        ->and($number->status())->toBeNull()
        ->and($number->statusValue)->toBe('NEW_STATE')
        ->and($number->quality())->toBeNull()
        ->and($number->qualityValue)->toBe('NA');
});

it('reads the number\'s health', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['health_status' => [
        'can_send_message' => 'LIMITED',
        'entities' => [['entity_type' => 'PHONE_NUMBER', 'id' => '106540352242922', 'can_send_message' => 'LIMITED', 'can_receive_call_sip' => 'AVAILABLE', 'additional_info' => ['Your display name has not been approved yet.']]],
    ], 'id' => '106540352242922'])]);

    $health = $client->phoneNumber()->health();
    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect($query)->toBe(['fields' => 'health_status'])
        ->and($health->canSend())->toBeTrue()
        ->and($health->entities[0]->canReceiveCallSip)->toBe(HealthLevel::Available)
        ->and($health->errors())->toBe([]);
});

it('verifies, registers and deregisters as Meta documents', function (): void {
    [$client, $graph] = fakeGraph(array_fill(0, 5, graphJson(['success' => true])));

    $client->phoneNumber()->requestCode(CodeMethod::Sms, 'en_US');
    $client->phoneNumber()->verifyCode('000000');
    $client->phoneNumber()->register('212834');
    $client->phoneNumber()->setPin('150954');
    $client->phoneNumber()->deregister();

    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/106540352242922/request_code')
        ->and($query)->toBe(['code_method' => 'SMS', 'language' => 'en_US'])
        ->and($graph->request(1)->getUri()->getPath())->toBe('/v27.0/106540352242922/verify_code')
        ->and($graph->body(1))->toBe(['code' => '000000'])
        ->and($graph->request(2)->getUri()->getPath())->toBe('/v27.0/106540352242922/register')
        ->and($graph->body(2))->toBe(['messaging_product' => 'whatsapp', 'pin' => '212834'])
        ->and($graph->request(3)->getUri()->getPath())->toBe('/v27.0/106540352242922')
        ->and($graph->body(3))->toBe(['pin' => '150954'])
        ->and([$graph->request(4)->getMethod(), $graph->request(4)->getUri()->getPath()])->toBe(['POST', '/v27.0/106540352242922/deregister']);
});

it('turns local storage on and off through the settings, as Meta documents', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true]), graphJson(['success' => true])]);

    $client->phoneNumber()->enableLocalStorage('BR');
    $client->phoneNumber()->disableLocalStorage();

    expect([$graph->request()->getMethod(), $graph->request()->getUri()->getPath()])->toBe(['POST', '/v27.0/106540352242922/settings'])
        ->and($graph->body())->toBe(['storage_configuration' => ['status' => 'IN_COUNTRY_STORAGE_ENABLED', 'data_localization_region' => 'BR']])
        ->and($graph->request(1)->getUri()->getPath())->toBe('/v27.0/106540352242922/settings')
        ->and($graph->body(1))->toBe(['storage_configuration' => ['status' => 'IN_COUNTRY_STORAGE_DISABLED']]);
});

it('fakes local storage, which changes only while the number is unregistered', function (): void {
    $number = (new ClientFake)->phoneNumber();

    expect(fn () => $number->enableLocalStorage('DE'))->toThrow(GraphException::class, 'Deregister');

    $number->deregister();
    $number->enableLocalStorage('DE');
    $number->assertLocalStorage('DE');
    $number->disableLocalStorage();
    $number->assertLocalStorage(null);

    expect(fn () => $number->enableLocalStorage('US'))->toThrow(InvalidRequest::class, 'must be one of AU');
});

it('refuses PINs, codes and regions Meta would reject', function (Closure $call, string $message): void {
    [$client] = fakeGraph([]);

    expect(fn () => $call($client->phoneNumber()))->toThrow(InvalidRequest::class, $message);
})->with([
    'short pin' => [fn ($number) => $number->register('1234'), 'PIN must be 6 digits'],
    'letters in pin' => [fn ($number) => $number->setPin('12a456'), 'PIN must be 6 digits'],
    'code' => [fn ($number) => $number->verifyCode('12345'), 'verification code must be 6 digits'],
    'region' => [fn ($number) => $number->enableLocalStorage('US'), 'must be one of AU'],
    'language' => [fn ($number) => $number->requestCode(CodeMethod::Voice, ''), 'language is empty'],
    'empty automation' => [fn ($number) => $number->configureAutomation(ConversationalAutomation::make()), 'changes nothing'],
]);

it('configures conversational components as Meta\'s sample does', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true])]);

    $client->phoneNumber()->configureAutomation(
        ConversationalAutomation::make()
            ->commands(Command::make('tickets', 'Book flight tickets'), Command::make('hotel', 'Book hotel'))
            ->prompts('Book a flight', 'plan a vacation')
            ->welcomeMessage(),
    );

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/106540352242922/conversational_automation')
        ->and($graph->body())->toBe([
            'enable_welcome_message' => true,
            'commands' => [
                ['command_name' => 'tickets', 'command_description' => 'Book flight tickets'],
                ['command_name' => 'hotel', 'command_description' => 'Book hotel'],
            ],
            'prompts' => ['Book a flight', 'plan a vacation'],
        ]);
});

it('reads the current conversational components', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['conversational_automation' => [
        'prompts' => ['Find the best hotels in the area', 'Find deals on rental cars'],
        'commands' => [['command_name' => 'tickets', 'command_description' => 'Book flight tickets'], ['command_description' => 'no name']],
    ], 'id' => '123456'])]);

    $automation = $client->phoneNumber()->automation();
    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect($query)->toBe(['fields' => 'conversational_automation'])
        ->and($automation->prompts)->toBe(['Find the best hotels in the area', 'Find deals on rental cars'])
        ->and($automation->commands)->toHaveCount(1)
        ->and($automation->commands[0]->name ?? null)->toBe('tickets')
        ->and($automation->welcomeMessage)->toBeFalse();
});

it('sets and reads the business public key for flow endpoints as Meta documents', function (): void {
    $key = "-----BEGIN PUBLIC KEY-----\nAAA\n-----END PUBLIC KEY-----";
    [$client, $graph] = fakeGraph([
        graphJson(['success' => true]),
        graphJson(['business_public_key' => $key, 'business_public_key_signature_status' => 'VALID']),
        graphJson(['business_public_key' => $key, 'business_public_key_signature_status' => 'MISMATCH']),
    ]);

    $client->phoneNumber()->setBusinessPublicKey($key);
    $stored = $client->phoneNumber()->businessPublicKey();

    expect($graph->request()->getMethod())->toBe('POST')
        ->and($graph->request()->getUri()->getPath())->toEndWith('/106540352242922/whatsapp_business_encryption')
        ->and($graph->body())->toBe(['business_public_key' => $key])
        ->and($graph->request(1)->getMethod())->toBe('GET')
        ->and($graph->request(1)->getUri()->getPath())->toEndWith('/106540352242922/whatsapp_business_encryption')
        ->and($stored->key)->toBe($key)
        ->and($stored->isValid())->toBeTrue()
        ->and($client->phoneNumber()->businessPublicKey()->isValid())->toBeFalse()
        ->and(fn () => $client->phoneNumber()->setBusinessPublicKey(' '))->toThrow(InvalidRequest::class);
});

it('fakes the business public key', function (): void {
    $fake = new ClientFake;

    expect($fake->phoneNumber()->businessPublicKey()->isValid())->toBeFalse();

    $fake->phoneNumber()->setBusinessPublicKey('-----BEGIN PUBLIC KEY-----');

    expect($fake->phoneNumber()->businessPublicKey())
        ->key->toBe('-----BEGIN PUBLIC KEY-----')
        ->isValid()->toBeTrue();
});

it('refuses conversational components over Meta\'s limits', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidRequest::class, $message);
})->with([
    'five prompts' => [fn (): ConversationalAutomation => ConversationalAutomation::make()->prompts('a', 'b', 'c', 'd', 'e'), 'between 0 and 4'],
    'long prompt' => [fn (): ConversationalAutomation => ConversationalAutomation::make()->prompts(str_repeat('a', 81)), 'at most 80'],
    'duplicate commands' => [fn (): ConversationalAutomation => ConversationalAutomation::make()->commands(Command::make('a', 'x'), Command::make('a', 'y')), 'unique names'],
    'many commands' => [fn (): ConversationalAutomation => ConversationalAutomation::make()->commands(...array_map(fn (int $i): Command => Command::make("c{$i}", 'x'), range(1, 31))), 'between 0 and 30'],
    'long command' => [fn (): Command => Command::make(str_repeat('a', 33), 'x'), 'at most 32'],
    'slash' => [fn (): Command => Command::make('/imagine', 'x'), 'without the leading slash'],
    'long hint' => [fn (): Command => Command::make('imagine', str_repeat('a', 257)), 'at most 256'],
]);

it('reads and updates the business profile as Meta documents', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['data' => [[
            'about' => 'My Butterfly Business sells butterflies',
            'address' => '101 Butterfly Ln., Butterfly, Ohio',
            'description' => 'We sell butterflies.',
            'email' => 'butterflies@butterflies.com',
            'messaging_product' => 'whatsapp',
            'profile_picture_url' => '2:c2FtcGxl...',
            'websites' => ['https://www.butterflies.com/', 'https://www.butterflies.com/amea/'],
            'vertical' => 'RETAIL',
        ]]]),
        graphJson(['success' => true]),
    ]);

    $profile = $client->businessProfile()->retrieve();
    parse_str($graph->request()->getUri()->getQuery(), $query);

    $client->businessProfile()->update(BusinessProfileUpdate::make()
        ->about('ABOUT')
        ->vertical(BusinessVertical::Beauty)
        ->email('hello@luckyshrub.com')
        ->websites('https://luckyshrub.com', 'http://instagram.com/luckyshrub')
        ->profilePicture('4::aW...'));

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/106540352242922/whatsapp_business_profile')
        ->and($query)->toBe(['fields' => BusinessProfileInfo::FIELDS])
        ->and($profile->about)->toBe('My Butterfly Business sells butterflies')
        ->and($profile->websites)->toHaveCount(2)
        ->and($profile->vertical())->toBe(BusinessVertical::Retail)
        ->and($graph->body(1))->toBe([
            'messaging_product' => 'whatsapp',
            'about' => 'ABOUT',
            'vertical' => 'BEAUTY',
            'email' => 'hello@luckyshrub.com',
            'websites' => ['https://luckyshrub.com', 'http://instagram.com/luckyshrub'],
            'profile_picture_handle' => '4::aW...',
        ]);
});

it('refuses profile changes Meta would reject', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidRequest::class, $message);
})->with([
    'nothing' => [fn (): array => BusinessProfileUpdate::make()->toArray(), 'changes nothing'],
    'long about' => [fn (): BusinessProfileUpdate => BusinessProfileUpdate::make()->about(str_repeat('a', 140)), 'at most 139'],
    'empty about' => [fn (): BusinessProfileUpdate => BusinessProfileUpdate::make()->about(''), 'is empty'],
    'long address' => [fn (): BusinessProfileUpdate => BusinessProfileUpdate::make()->address(str_repeat('a', 257)), 'at most 256'],
    'long description' => [fn (): BusinessProfileUpdate => BusinessProfileUpdate::make()->description(str_repeat('a', 513)), 'at most 512'],
    'bad email' => [fn (): BusinessProfileUpdate => BusinessProfileUpdate::make()->email('not-an-email'), 'not a valid email'],
    'three websites' => [fn (): BusinessProfileUpdate => BusinessProfileUpdate::make()->websites('https://a.com', 'https://b.com', 'https://c.com'), 'between 1 and 2'],
    'no scheme' => [fn (): BusinessProfileUpdate => BusinessProfileUpdate::make()->websites('luckyshrub.com'), 'http or https URL'],
    'ftp' => [fn (): BusinessProfileUpdate => BusinessProfileUpdate::make()->websites('ftp://luckyshrub.com'), 'http or https URL'],
]);

it('clears the vertical with an empty string', function (): void {
    expect(BusinessProfileUpdate::make()->vertical(null)->toArray())->toBe(['messaging_product' => 'whatsapp', 'vertical' => '']);
});

it('fakes verifying and registering a new number', function (): void {
    $fake = new ClientFake;
    $number = $fake->phoneNumber()->unverified()->expectCode('654321');

    expect($number->retrieve()->isVerified())->toBeFalse()
        ->and($number->health()->canSend())->toBeFalse()
        ->and(fn () => $number->register('123456'))->toThrow(GraphException::class, 'Verify the phone number')
        ->and(fn () => $number->verifyCode('654321'))->toThrow(GraphException::class, 'incorrect');

    $number->requestCode(CodeMethod::Voice, 'en');
    $number->assertCodeRequested(CodeMethod::Voice);

    expect(fn () => $number->verifyCode('111111'))->toThrow(GraphException::class, 'incorrect');

    $number->verifyCode('654321');
    $number->register('123456');
    $number->assertRegistered();

    expect($number->retrieve()->isConnected())->toBeTrue()
        ->and($number->retrieve()->id)->toBe('106540352242922')
        ->and(fn () => $number->requestCode(CodeMethod::Sms, 'en'))->toThrow(GraphException::class, '136024');

    $number->deregister();

    expect(fn () => $number->register('999999'))->toThrow(GraphException::class, 'PIN is incorrect');

    $number->setPin('999999');
    $number->register('999999');
    $number->assertRegistered();
});

it('fakes conversational components, profile and the number list', function (): void {
    $fake = new ClientFake;

    $fake->phoneNumber()->configureAutomation(ConversationalAutomation::make()->prompts('Plan a trip'));
    $fake->phoneNumber()->configureAutomation(ConversationalAutomation::make()->commands(Command::make('book', 'Book a room'))->welcomeMessage());

    $fake->businessProfile()->update(BusinessProfileUpdate::make()->about('Hi')->profilePicture('fake-handle-1'));
    $fake->businessProfile()->update(BusinessProfileUpdate::make()->address('Kampala'));

    $fake->phoneNumbers()->add('1', '+1 555-005-1310', 'Lucky Shrub');
    $fake->phoneNumbers()->add('2', '+1 555-005-1311', 'Lucky Shrub Two', ['status' => 'FLAGGED']);

    $automation = $fake->phoneNumber()->automation();
    $profile = $fake->businessProfile()->retrieve();
    $numbers = $fake->phoneNumbers()->list()->items;

    expect($automation->prompts)->toBe(['Plan a trip'])
        ->and($automation->commands[0]->name ?? null)->toBe('book')
        ->and($automation->welcomeMessage)->toBeTrue()
        ->and($profile->about)->toBe('Hi')
        ->and($profile->address)->toBe('Kampala')
        ->and($profile->profilePictureUrl)->toBe('fake-handle-1')
        ->and($numbers)->toHaveCount(2)
        ->and($numbers[1]->status())->toBe(PhoneNumberStatus::Flagged)
        ->and(fn () => $fake->phoneNumber()->configureAutomation(ConversationalAutomation::make()))->toThrow(InvalidRequest::class);
});

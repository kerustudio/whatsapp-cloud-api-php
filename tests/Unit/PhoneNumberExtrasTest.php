<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Compliance\ComplianceInfo;
use KeruStudio\WhatsAppCloudApi\Compliance\CustomerCare;
use KeruStudio\WhatsAppCloudApi\Compliance\EntityType;
use KeruStudio\WhatsAppCloudApi\Compliance\GrievanceOfficer;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\NameStatus;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\OfficialBusinessApplication;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\OfficialBusinessStatus;
use KeruStudio\WhatsAppCloudApi\QrCodes\QrImageFormat;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\OfficialBusinessApplicationResult;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\WebhookConfiguration;
use KeruStudio\WhatsAppCloudApi\Responses\QrCodes\QrCode;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;
use KeruStudio\WhatsAppCloudApi\Testing\PhoneNumberFake;

function complianceInfo(): ComplianceInfo
{
    return ComplianceInfo::make(
        'Lucky Shrub Private Limited',
        EntityType::PrivateCompany,
        GrievanceOfficer::make('Chandravati P.', 'chandravati@luckyshrub.com', '+913198375084'),
        CustomerCare::make('support@luckyshrub.com', landlineNumber: '+914422987654'),
    );
}

it('submits a new display name for review and reads its status', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['success' => true]),
        graphJson(['new_display_name' => 'Lucky Shrub', 'new_name_status' => 'PENDING_REVIEW', 'id' => '106540352242922']),
    ]);

    $client->phoneNumber()->requestDisplayName('Lucky Shrub');
    $request = $client->phoneNumber()->displayNameRequest();

    expect($graph->request()->getMethod())->toBe('POST')
        ->and($graph->request()->getUri()->getPath())->toBe('/v27.0/106540352242922')
        ->and($graph->query())->toBe(['new_display_name' => 'Lucky Shrub'])
        ->and($graph->query(1))->toBe(['fields' => 'new_display_name,new_name_status'])
        ->and($request->name)->toBe('Lucky Shrub')
        ->and($request->status())->toBe(NameStatus::PendingReview)
        ->and($request->isPending())->toBeTrue();
});

it('reads where the number\'s webhooks go', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'webhook_configuration' => [
            'phone_number' => 'https://my-phone-alternate-callback.com/webhook',
            'whatsapp_business_account' => 'https://my-waba-alternate-callback.com/webhook',
            'application' => 'https://my-production-callback.com/webhook',
        ],
        'id' => '106540352242922',
    ])]);

    $configuration = $client->phoneNumber()->webhookConfiguration();

    expect($graph->query())->toBe(['fields' => 'webhook_configuration'])
        ->and($configuration->businessAccount)->toBe('https://my-waba-alternate-callback.com/webhook')
        ->and($configuration->effectiveUrl())->toBe('https://my-phone-alternate-callback.com/webhook')
        ->and((new WebhookConfiguration(null, null, 'https://app.example/webhook'))->effectiveUrl())->toBe('https://app.example/webhook');
});

it('overrides and restores the number\'s webhook callback URL', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true]), graphJson(['success' => true])]);

    $client->phoneNumber()->overrideWebhook('https://my-phone-alternate-callback.com/webhook', 'myvoiceismypassport?');
    $client->phoneNumber()->removeWebhookOverride();

    expect($graph->body())->toBe(['webhook_configuration' => [
        'override_callback_uri' => 'https://my-phone-alternate-callback.com/webhook',
        'verify_token' => 'myvoiceismypassport?',
    ]])->and($graph->body(1))->toBe(['webhook_configuration' => ['override_callback_uri' => '']]);
});

it('refuses callback URLs Meta would not call', function (string $url, string $token, string $message): void {
    expect(fn () => (new ClientFake)->phoneNumber()->overrideWebhook($url, $token))->toThrow(InvalidRequest::class, $message);
})->with([
    'http' => ['http://example.com/webhook', 'token', 'not an https URL'],
    'not a URL' => ['example.com/webhook', 'token', 'not an https URL'],
    'too long' => ['https://example.com/'.str_repeat('a', 181), 'token', 'at most 200'],
    'no token' => ['https://example.com/webhook', ' ', 'webhook verify token'],
]);

it('turns payload encryption on and off and reads its state', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['success' => true]),
        graphJson(['calling' => ['status' => 'DISABLED'], 'payload_encryption' => [
            'status' => 'enabled',
            'client_encryption_key_fingerprint' => 'a1b2c3',
            'cloud_encryption_key' => 'MIIBIjANBgkqh',
        ]]),
        graphJson(['success' => true]),
    ]);

    $client->phoneNumber()->enablePayloadEncryption('MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA');
    $encryption = $client->phoneNumber()->payloadEncryption();
    $client->phoneNumber()->disablePayloadEncryption();

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/106540352242922/settings')
        ->and($graph->body())->toBe(['payload_encryption' => ['status' => 'enabled', 'client_encryption_key' => 'MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA']])
        ->and($encryption->enabled)->toBeTrue()
        ->and($encryption->clientKeyFingerprint)->toBe('a1b2c3')
        ->and($encryption->cloudEncryptionKey)->toBe('MIIBIjANBgkqh')
        ->and($graph->body(2))->toBe(['payload_encryption' => ['status' => 'disabled']]);
});

it('sends an encrypted message and returns the encrypted response', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['encrypted_contents' => 'eyJhbGciOiJSU0EtT0FFUCIsImVuYyI6IkEyNTZHQ00ifQ.response']),
        graphJson(['success' => true]),
    ]);

    $response = $client->messages()->sendEncrypted('eyJhbGciOiJSU0EtT0FFUCIsImVuYyI6IkEyNTZHQ00ifQ.request');

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/106540352242922/messages_encrypted')
        ->and($graph->body())->toBe(['messaging_product' => 'whatsapp', 'encrypted_contents' => 'eyJhbGciOiJSU0EtT0FFUCIsImVuYyI6IkEyNTZHQ00ifQ.request'])
        ->and($response)->toBe('eyJhbGciOiJSU0EtT0FFUCIsImVuYyI6IkEyNTZHQ00ifQ.response')
        ->and(fn () => $client->messages()->sendEncrypted('eyJ.request'))->toThrow(UnexpectedResponse::class);
});

it('creates, changes, reads, lists and deletes QR codes', function (): void {
    $qr = ['code' => '4O4YGZEG3RIVE1', 'prefilled_message' => 'Cyber Monday 1', 'deep_link_url' => 'https://wa.me/message/4O4YGZEG3RIVE1'];
    [$client, $graph] = fakeGraph([
        graphJson([...$qr, 'qr_image_url' => 'https://scontent-iad3-2.xx.fbcdn.net/m1/v/t6/qr.png']),
        graphJson([...$qr, 'prefilled_message' => 'Cyber Tuesday']),
        graphJson(['data' => [[...$qr, 'qr_image_url' => 'https://scontent-iad3-2.xx.fbcdn.net/m1/v/t6/qr.svg']]]),
        graphJson(['data' => [$qr, ['code' => 'incomplete']], 'paging' => ['cursors' => ['before' => 'QVFI', 'after' => 'QVFJ'], 'next' => 'https://graph.facebook.com/next']]),
        graphJson(['success' => true]),
    ]);

    $created = $client->qrCodes()->create('Cyber Monday 1', QrImageFormat::Png);
    $updated = $client->qrCodes()->update('4O4YGZEG3RIVE1', 'Cyber Tuesday');
    $retrieved = $client->qrCodes()->retrieve('4O4YGZEG3RIVE1', QrImageFormat::Svg);
    $page = $client->qrCodes()->list(limit: 25);
    $client->qrCodes()->delete('4O4YGZEG3RIVE1');

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/106540352242922/message_qrdls')
        ->and($graph->body())->toBe(['prefilled_message' => 'Cyber Monday 1', 'generate_qr_image' => 'PNG'])
        ->and($created->imageUrl)->toBe('https://scontent-iad3-2.xx.fbcdn.net/m1/v/t6/qr.png')
        ->and($created->deepLinkUrl)->toBe('https://wa.me/message/4O4YGZEG3RIVE1')
        ->and($graph->body(1))->toBe(['code' => '4O4YGZEG3RIVE1', 'prefilled_message' => 'Cyber Tuesday'])
        ->and($updated->prefilledMessage)->toBe('Cyber Tuesday')
        ->and($graph->request(2)->getUri()->getPath())->toBe('/v27.0/106540352242922/message_qrdls/4O4YGZEG3RIVE1')
        ->and($graph->query(2))->toBe(['fields' => 'code,prefilled_message,deep_link_url,qr_image_url.format(SVG)'])
        ->and($retrieved->imageUrl)->toEndWith('qr.svg')
        ->and($graph->query(3))->toBe(['fields' => 'code,prefilled_message,deep_link_url', 'limit' => '25'])
        ->and($page->items)->toHaveCount(1)
        ->and($page->hasMore)->toBeTrue()
        ->and($graph->request(4)->getMethod())->toBe('DELETE')
        ->and($graph->request(4)->getUri()->getPath())->toBe('/v27.0/106540352242922/message_qrdls/4O4YGZEG3RIVE1');
});

it('refuses QR code requests Meta would refuse', function (Closure $request, string $message): void {
    expect(fn () => $request((new ClientFake)->qrCodes()))->toThrow(InvalidRequest::class, $message);
})->with([
    'message too long' => [fn ($qrCodes) => $qrCodes->create(str_repeat('a', 141)), 'at most 140'],
    'empty message' => [fn ($qrCodes) => $qrCodes->create(''), 'prefilled message'],
    'page too big' => [fn ($qrCodes) => $qrCodes->list(limit: 26), 'page size'],
    'no code' => [fn ($qrCodes) => $qrCodes->delete(''), 'QR code'],
]);

it('reads the Official Business Account status and applies for it', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['official_business_account' => ['oba_status' => 'NOT_STARTED'], 'id' => '106540352242922']),
        graphJson(['success' => true, 'message' => 'Request submitted', 'updated_status' => ['id' => '106540352242922', 'oba_status' => 'PENDING', 'status_message' => 'Under review'], 'tracking_id' => 'OBA-123']),
    ]);
    $links = array_map(static fn (int $i): string => "https://news.example.com/lucky-shrub-{$i}", range(1, 5));

    $status = $client->officialBusinessAccount()->status();
    $result = $client->officialBusinessAccount()->apply(
        OfficialBusinessApplication::make('https://www.luckyshrub.com', 'US')
            ->language('en')
            ->parentBusiness('Lucky Shrub Holdings')
            ->supportingLinks(...$links)
            ->additionalInformation('Featured in national press.'),
    );

    expect($graph->query())->toBe(['fields' => 'official_business_account'])
        ->and($status->status())->toBe(OfficialBusinessStatus::NotStarted)
        ->and($status->isApproved())->toBeFalse()
        ->and($graph->request(1)->getUri()->getPath())->toBe('/v27.0/106540352242922/official_business_account')
        ->and($graph->body(1))->toBe([
            'business_website_url' => 'https://www.luckyshrub.com',
            'primary_country_of_operation' => 'US',
            'primary_language' => 'en',
            'parent_business_or_brand' => 'Lucky Shrub Holdings',
            'supporting_links' => $links,
            'additional_supporting_information' => 'Featured in national press.',
        ])
        ->and($result->success)->toBeTrue()
        ->and($result->status->status())->toBe(OfficialBusinessStatus::Pending)
        ->and($result->status->message)->toBe('Under review')
        ->and($result->trackingId)->toBe('OBA-123');
});

it('refuses Official Business Account requests Meta would refuse', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidRequest::class, $message);
})->with([
    'website not a URL' => [fn (): OfficialBusinessApplication => OfficialBusinessApplication::make('luckyshrub', 'US'), 'business website URL'],
    'no country' => [fn (): OfficialBusinessApplication => OfficialBusinessApplication::make('https://www.luckyshrub.com', ''), 'primary country'],
    'too few links' => [fn (): OfficialBusinessApplication => OfficialBusinessApplication::make('https://www.luckyshrub.com', 'US')->supportingLinks('https://a.example', 'https://b.example', 'https://c.example', 'https://d.example'), 'supporting links'],
    'a link not a URL' => [fn (): OfficialBusinessApplication => OfficialBusinessApplication::make('https://www.luckyshrub.com', 'US')->supportingLinks('https://a.example', 'https://b.example', 'https://c.example', 'https://d.example', 'e'), 'supporting link'],
]);

it('submits and reads India compliance information', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['success' => true]),
        graphJson(['data' => [['whatsapp_business_account_id' => '102290129340398', 'messaging_product' => 'whatsapp', ...complianceInfo()->toArray()]]]),
        graphJson(['data' => []]),
    ]);

    $client->complianceInfo()->update(complianceInfo());

    expect($graph->request()->getUri()->getPath())->toBe('/v27.0/106540352242922/business_compliance_info')
        ->and($graph->body())->toBe([
            'messaging_product' => 'whatsapp',
            'entity_name' => 'Lucky Shrub Private Limited',
            'entity_type' => 'PRIVATE_COMPANY',
            'grievance_officer_details' => ['name' => 'Chandravati P.', 'email' => 'chandravati@luckyshrub.com', 'mobile_number' => '+913198375084'],
            'customer_care_details' => ['email' => 'support@luckyshrub.com', 'landline_number' => '+914422987654'],
        ])
        ->and($client->complianceInfo()->retrieve())->toEqual(complianceInfo())
        ->and($client->complianceInfo()->retrieve())->toBeNull();
});

it('states a custom entity type and registration where Meta allows them', function (): void {
    $other = ComplianceInfo::make('Lucky Shrub Trust', EntityType::Other, complianceInfo()->grievanceOfficer, complianceInfo()->customerCare, 'Trust')->registered();
    $partnership = ComplianceInfo::make('Lucky Shrub & Co', EntityType::Partnership, complianceInfo()->grievanceOfficer, complianceInfo()->customerCare)->registered(false);

    expect($other->toArray())->toMatchArray(['entity_type' => 'OTHER', 'entity_type_custom' => 'Trust', 'is_registered' => true])
        ->and($partnership->toArray()['is_registered'])->toBeFalse()
        ->and(ComplianceInfo::from([...$partnership->toArray(), 'entity_type' => 'Partnership']))->toEqual($partnership);
});

it('refuses compliance information Meta would refuse', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidRequest::class, $message);
})->with([
    'entity name too short' => [fn (): ComplianceInfo => ComplianceInfo::make('L', EntityType::PrivateCompany, complianceInfo()->grievanceOfficer, complianceInfo()->customerCare), 'at least 2'],
    'entity name too long' => [fn (): ComplianceInfo => ComplianceInfo::make(str_repeat('a', 129), EntityType::PrivateCompany, complianceInfo()->grievanceOfficer, complianceInfo()->customerCare), 'at most 128'],
    'other without a custom type' => [fn (): ComplianceInfo => ComplianceInfo::make('Lucky Shrub', EntityType::Other, complianceInfo()->grievanceOfficer, complianceInfo()->customerCare), 'custom entity type'],
    'registration of a company' => [fn (): ComplianceInfo => complianceInfo()->registered(), 'registration'],
    'email not an email' => [fn (): CustomerCare => CustomerCare::make('support'), 'not an email address'],
    'email too long' => [fn (): GrievanceOfficer => GrievanceOfficer::make('Chandravati P.', 'cc@'.str_repeat('a', 60).'.'.str_repeat('b', 60).'.com'), 'at most 127'],
    'empty mobile number' => [fn (): CustomerCare => CustomerCare::make('support@luckyshrub.com', ''), 'customer care mobile number'],
]);

it('approves a requested display name at the next registration in the fake', function (): void {
    $phoneNumber = (new ClientFake)->phoneNumber();

    $phoneNumber->requestDisplayName('Lucky Shrub');
    $phoneNumber->register('123456');

    expect($phoneNumber->retrieve()->verifiedName)->toBe('Fake Business')
        ->and($phoneNumber->displayNameRequest()->isPending())->toBeTrue();

    $phoneNumber->approveDisplayName()->register('123456');

    expect($phoneNumber->retrieve()->verifiedName)->toBe('Lucky Shrub')
        ->and($phoneNumber->displayNameRequest()->status())->toBeNull()
        ->and(fn (): PhoneNumberFake => $phoneNumber->approveDisplayName())->toThrow(GraphException::class);
});

it('keeps phone number extras in the fakes', function (): void {
    $client = new ClientFake;

    $client->phoneNumber()->overrideWebhook('https://example.com/webhook', 'token');
    $client->phoneNumber()->enablePayloadEncryption('MIIBIjANBgkqh');
    $qr = $client->qrCodes()->create('Hi, I want to book a table', QrImageFormat::Svg);
    $client->qrCodes()->update($qr->code, 'Hi, I want to order');
    $client->complianceInfo()->update(complianceInfo());

    expect($client->phoneNumber()->webhookConfiguration()->effectiveUrl())->toBe('https://example.com/webhook')
        ->and($client->phoneNumber()->payloadEncryption()->enabled)->toBeTrue()
        ->and($qr->code)->toHaveLength(14)
        ->and($qr->imageUrl)->toEndWith('.svg')
        ->and($client->qrCodes()->retrieve($qr->code)->prefilledMessage)->toBe('Hi, I want to order')
        ->and($client->qrCodes()->list()->items)->toHaveCount(1)
        ->and($client->complianceInfo()->retrieve())->toBe($client->complianceInfo()->retrieve())
        ->and($client->messages()->sendEncrypted('eyJ.request'))->toBe('fake.encrypted.response.1')
        ->and($client->messages()->sentEncrypted())->toBe(['eyJ.request']);

    $client->phoneNumber()->removeWebhookOverride();
    $client->phoneNumber()->disablePayloadEncryption();
    $client->qrCodes()->delete($qr->code);

    expect($client->phoneNumber()->webhookConfiguration()->effectiveUrl())->toBeNull()
        ->and($client->phoneNumber()->payloadEncryption()->enabled)->toBeFalse()
        ->and(fn (): QrCode => $client->qrCodes()->retrieve($qr->code))->toThrow(GraphException::class);
});

it('moves an Official Business Account request through review in the fake', function (): void {
    $oba = (new ClientFake)->officialBusinessAccount();
    $application = OfficialBusinessApplication::make('https://www.luckyshrub.com', 'US');

    expect($oba->apply($application)->status->status())->toBe(OfficialBusinessStatus::Pending)
        ->and(fn (): OfficialBusinessApplicationResult => $oba->apply($application))->toThrow(GraphException::class, 'already PENDING');

    $oba->setStatus(OfficialBusinessStatus::Rejected);

    expect($oba->apply($application)->trackingId)->toBe('fake-oba-request-2')
        ->and($oba->applications())->toHaveCount(2);
});

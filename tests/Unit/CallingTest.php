<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Calling\AudioCodec;
use KeruStudio\WhatsAppCloudApi\Calling\CallDirection;
use KeruStudio\WhatsAppCloudApi\Calling\CallHours;
use KeruStudio\WhatsAppCloudApi\Calling\CallIconVisibility;
use KeruStudio\WhatsAppCloudApi\Calling\CallingRestrictionType;
use KeruStudio\WhatsAppCloudApi\Calling\CallLink;
use KeruStudio\WhatsAppCloudApi\Calling\CallOutcome;
use KeruStudio\WhatsAppCloudApi\Calling\CallPermissionMode;
use KeruStudio\WhatsAppCloudApi\Calling\CallSettings;
use KeruStudio\WhatsAppCloudApi\Calling\CallStatus;
use KeruStudio\WhatsAppCloudApi\Calling\DayOfWeek;
use KeruStudio\WhatsAppCloudApi\Calling\Recording;
use KeruStudio\WhatsAppCloudApi\Calling\Sdp;
use KeruStudio\WhatsAppCloudApi\Calling\Sip;
use KeruStudio\WhatsAppCloudApi\Calling\SipServer;
use KeruStudio\WhatsAppCloudApi\Calling\SrtpKeyExchange;
use KeruStudio\WhatsAppCloudApi\Calling\Transcript;
use KeruStudio\WhatsAppCloudApi\Calling\Transcription;
use KeruStudio\WhatsAppCloudApi\Calling\TranscriptSegment;
use KeruStudio\WhatsAppCloudApi\Calling\Voicemail;
use KeruStudio\WhatsAppCloudApi\Exceptions\CallConnectionFailed;
use KeruStudio\WhatsAppCloudApi\Exceptions\CallingUnavailable;
use KeruStudio\WhatsAppCloudApi\Exceptions\CallInProgress;
use KeruStudio\WhatsAppCloudApi\Exceptions\CallLimitReached;
use KeruStudio\WhatsAppCloudApi\Exceptions\CallPermissionAlreadyGranted;
use KeruStudio\WhatsAppCloudApi\Exceptions\CallPermissionRequestLimitReached;
use KeruStudio\WhatsAppCloudApi\Exceptions\CallPermissionRequired;
use KeruStudio\WhatsAppCloudApi\Exceptions\CallRateLimitExceeded;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMedia;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\RecipientUncallable;
use KeruStudio\WhatsAppCloudApi\Exceptions\Retryable;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\CallButton;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateButton;
use KeruStudio\WhatsAppCloudApi\Responses\Calling\CallStarted;
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Button;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallConnected;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallCreated;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallRecordingAvailable;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallStatusUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallTerminated;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallTranscriptionAvailable;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\AudioMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Webhook;

const OFFER = "v=0\r\no=- 7669997803033704573 2 IN IP4 127.0.0.1\r\ns=-\r\nt=0 0\r\n";

it('builds Meta\'s call settings sample', function (): void {
    $settings = CallSettings::make()
        ->enabled()
        ->iconVisibility(CallIconVisibility::Default)
        ->showIconIn('US', 'BR')
        ->hours(CallHours::in('America/Manaus')
            ->open(DayOfWeek::Monday, '0400', '1020')
            ->open(DayOfWeek::Tuesday, '0108', '1020')
            ->holiday('2026-01-01', '0000', '2359'))
        ->callbackPermission()
        ->sip(Sip::enabled(SipServer::make('sip.example.com', 5061, ['tgrp' => 'kololo'])))
        ->additionalCodecs(AudioCodec::Pcma, AudioCodec::Pcmu)
        ->voicemail(Voicemail::announce('938884519013664')->onReject()->afterRinging(20));

    expect($settings->toArray())->toBe([
        'status' => 'ENABLED',
        'call_icon_visibility' => 'DEFAULT',
        'call_icons' => ['restrict_to_user_countries' => ['US', 'BR']],
        'callback_permission_status' => 'ENABLED',
        'call_hours' => [
            'status' => 'ENABLED',
            'timezone_id' => 'America/Manaus',
            'weekly_operating_hours' => [
                ['day_of_week' => 'MONDAY', 'open_time' => '0400', 'close_time' => '1020'],
                ['day_of_week' => 'TUESDAY', 'open_time' => '0108', 'close_time' => '1020'],
            ],
            'holiday_schedule' => [
                ['date' => '2026-01-01', 'start_time' => '0000', 'end_time' => '2359'],
            ],
        ],
        'sip' => [
            'status' => 'ENABLED',
            'servers' => [['hostname' => 'sip.example.com', 'port' => 5061, 'request_uri_user_params' => ['tgrp' => 'kololo']]],
        ],
        'audio' => ['additional_codecs' => ['PCMA', 'PCMU']],
        'voicemail' => [
            'status' => 'ENABLED',
            'triggers' => ['REJECT', 'TIMEOUT'],
            'audio' => ['default' => ['announcement_media_id' => '938884519013664', 'timeout_seconds' => 20]],
        ],
    ]);
});

it('sends only the call settings that change', function (): void {
    expect(CallSettings::make()->enabled(false)->toArray())->toBe(['status' => 'DISABLED'])
        ->and(CallSettings::make()->permissionMode(CallPermissionMode::UnlessPermissionRevoked)->toArray())->toBe(['call_permission_mode' => 'ALLOW_UNLESS_PERMISSION_REVOKED'])
        ->and(CallSettings::make()->hours(CallHours::always('Africa/Kampala'))->toArray())->toBe(['call_hours' => ['status' => 'DISABLED', 'timezone_id' => 'Africa/Kampala']])
        ->and(CallSettings::make()->sip(Sip::disabled())->toArray())->toBe(['sip' => ['status' => 'DISABLED']])
        ->and(CallSettings::make()->voicemail(Voicemail::disabled())->toArray())->toBe(['voicemail' => ['status' => 'DISABLED']])
        ->and(CallSettings::make()->isEmpty())->toBeTrue()
        ->and(CallSettings::make()->callbackPermission(false)->isEmpty())->toBeFalse();
});

it('reads call settings back, restrictions included', function (): void {
    $settings = CallSettings::from([
        'status' => 'ENABLED',
        'call_icon_visibility' => 'DISABLE_ALL',
        'call_icons' => ['restrict_to_user_countries' => ['UG']],
        'callback_permission_status' => 'DISABLED',
        'call_permission_mode' => 'ALLOW_APPROVED_PERMISSION_ONLY',
        'call_hours' => [
            'status' => 'ENABLED',
            'timezone_id' => 'Africa/Kampala',
            'weekly_operating_hours' => [['day_of_week' => 'FRIDAY', 'open_time' => '0800', 'close_time' => '1700']],
        ],
        'sip' => [
            'status' => 'ENABLED',
            'webhook_delivery' => 'ENABLED',
            'srtp_key_exchange_protocol' => 'SDES',
            'servers' => [['hostname' => 'sip.example.com', 'port' => 5061, 'sip_user_password' => 's3cret']],
        ],
        'audio' => ['additional_codecs' => ['PCMU']],
        'voicemail' => ['status' => 'ENABLED', 'triggers' => ['TIMEOUT'], 'audio' => ['default' => ['announcement_media_id' => 938884519013664, 'timeout_seconds' => 15]]],
        'restrictions' => ['restrictions_list' => [[
            'type' => 'RESTRICTED_BUSINESS_INITIATED_CALLING',
            'reason' => 'Business initiated calling capability has been temporarily disabled for this phone number due to high negative feedback from users.',
            'expiration' => 1754072386,
        ]]],
    ]);

    expect($settings->enabled)->toBeTrue()
        ->and($settings->iconVisibility)->toBe(CallIconVisibility::DisableAll)
        ->and($settings->iconCountries)->toBe(['UG'])
        ->and($settings->callbackPermission)->toBeFalse()
        ->and($settings->permissionMode)->toBe(CallPermissionMode::ApprovedPermissionOnly)
        ->and($settings->hours?->toArray()['weekly_operating_hours'])->toBe([['day_of_week' => 'FRIDAY', 'open_time' => '0800', 'close_time' => '1700']])
        ->and($settings->sip?->webhooks)->toBeTrue()
        ->and($settings->sip?->keyExchange)->toBe(SrtpKeyExchange::Sdes)
        ->and($settings->sip?->server?->password)->toBe('s3cret')
        ->and(print_r($settings->sip?->server, true))->not->toContain('s3cret')
        ->and($settings->additionalCodecs)->toBe([AudioCodec::Pcmu])
        ->and($settings->voicemail?->announcementMediaId)->toBe('938884519013664')
        ->and($settings->voicemail?->onReject)->toBeFalse()
        ->and($settings->voicemail?->ringSeconds)->toBe(15)
        ->and($settings->restrictions[0]->type)->toBe(CallingRestrictionType::BusinessInitiated)
        ->and($settings->restrictions[0]->expiresAt?->getTimestamp())->toBe(1754072386);
});

it('enforces call settings rules', function (Closure $build, string $message): void {
    expect($build)->toThrow(InvalidRequest::class, $message);
})->with([
    'nothing to change' => [fn (): array => CallSettings::make()->toArray(), 'change nothing'],
    'lowercase country' => [fn (): CallSettings => CallSettings::make()->showIconIn('ug'), 'two-letter country code'],
    'hours without days' => [fn (): array => CallHours::in('Africa/Kampala')->toArray(), 'at least one day open'],
    'closing before opening' => [fn (): CallHours => CallHours::in('UTC')->open(DayOfWeek::Monday, '1700', '0800'), 'open before they close'],
    'not a time' => [fn (): CallHours => CallHours::in('UTC')->open(DayOfWeek::Monday, '8:00', '1700'), '24-hour time'],
    'overlapping hours' => [fn (): CallHours => CallHours::in('UTC')->open(DayOfWeek::Monday, '0800', '1200')->open(DayOfWeek::Monday, '1100', '1700'), 'overlap'],
    'three stretches a day' => [fn (): CallHours => CallHours::in('UTC')->openOn([DayOfWeek::Monday], '0800', '0900')->open(DayOfWeek::Monday, '1000', '1100')->open(DayOfWeek::Monday, '1200', '1300'), 'at most 2 times'],
    'bad holiday' => [fn (): CallHours => CallHours::in('UTC')->holiday('25/12/2026', '0000', '2359'), 'date such as'],
    'voicemail without a trigger' => [fn (): array => Voicemail::announce('1')->toArray(), 'needs onReject()'],
    'voicemail rings too long' => [fn (): Voicemail => Voicemail::announce('1')->afterRinging(31), 'voicemail ring time'],
    'SIP port' => [fn (): SipServer => SipServer::make('sip.example.com', 70000), 'SIP server port'],
    'long recording purpose' => [fn (): Recording => Recording::enabled(str_repeat('a', 251), 'en_US'), 'recording purpose'],
    'empty SDP' => [fn (): Sdp => Sdp::offer(' '), 'SDP'],
]);

it('updates and retrieves call settings', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['success' => true]),
        graphJson(['calling' => ['status' => 'ENABLED', 'sip' => ['status' => 'DISABLED']], 'id' => '106540352242922']),
    ]);

    $client->callSettings()->update(CallSettings::make()->enabled()->callbackPermission());
    $settings = $client->callSettings()->retrieve(withSipPassword: true);

    expect($graph->request(0)->getMethod())->toBe('POST')
        ->and((string) $graph->request(0)->getUri())->toBe('https://graph.facebook.com/v27.0/106540352242922/settings')
        ->and($graph->body(0))->toBe(['calling' => ['status' => 'ENABLED', 'callback_permission_status' => 'ENABLED']])
        ->and($graph->request(1)->getUri()->getQuery())->toBe('include_sip_credentials=true')
        ->and($settings->enabled)->toBeTrue()
        ->and($settings->sip?->enabled)->toBeFalse();
});

it('places a call with recording and transcription', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['messaging_product' => 'whatsapp', 'calls' => [['id' => 'wacid.HBgLMTIxODU1NTI4MjgVAgARGCAyODRQIAFRoA']]])]);

    $call = $client->calls()->connect(
        '+1 218 555 2828',
        Sdp::offer(OFFER),
        recording: Recording::enabled('quality assurance', 'en_US'),
        transcription: Transcription::disabled(),
        callbackData: 'TRx334DUDFTI4Mj',
    );

    expect($call->id)->toBe('wacid.HBgLMTIxODU1NTI4MjgVAgARGCAyODRQIAFRoA')
        ->and((string) $graph->request()->getUri())->toBe('https://graph.facebook.com/v27.0/106540352242922/calls')
        ->and($graph->body())->toBe([
            'messaging_product' => 'whatsapp',
            'to' => '12185552828',
            'session' => ['sdp_type' => 'offer', 'sdp' => OFFER],
            'recording' => ['status' => 'ENABLED', 'purpose' => 'quality assurance', 'announcement_language' => 'en_US'],
            'transcription' => ['status' => 'DISABLED'],
            'biz_opaque_callback_data' => 'TRx334DUDFTI4Mj',
            'action' => 'connect',
        ]);
});

it('calls users by BSUID', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['calls' => [['id' => 'wacid.1']]])]);

    $client->calls()->connect(User::withBsuid('US.13491208655302741918'), Sdp::offer(OFFER), messagingAccountId: '1234');

    expect($graph->body())->toBe([
        'messaging_product' => 'whatsapp',
        'recipient' => 'US.13491208655302741918',
        'session' => ['sdp_type' => 'offer', 'sdp' => OFFER],
        'action' => 'connect',
        'messaging_account_id' => '1234',
    ]);
});

it('answers, rejects and ends calls', function (): void {
    [$client, $graph] = fakeGraph(array_fill(0, 4, graphJson(['messaging_product' => 'whatsapp', 'success' => true])));
    $calls = $client->calls();

    $calls->preAccept('wacid.1', Sdp::answer(OFFER));
    $calls->accept('wacid.1', Sdp::answer(OFFER), callbackData: 'ticket-7');
    $calls->reject('wacid.2');
    $calls->terminate('wacid.1');

    expect($graph->body(0))->toBe(['messaging_product' => 'whatsapp', 'call_id' => 'wacid.1', 'session' => ['sdp_type' => 'answer', 'sdp' => OFFER], 'action' => 'pre_accept'])
        ->and($graph->body(1))->toBe(['messaging_product' => 'whatsapp', 'call_id' => 'wacid.1', 'session' => ['sdp_type' => 'answer', 'sdp' => OFFER], 'biz_opaque_callback_data' => 'ticket-7', 'action' => 'accept'])
        ->and($graph->body(2))->toBe(['messaging_product' => 'whatsapp', 'call_id' => 'wacid.2', 'action' => 'reject'])
        ->and($graph->body(3))->toBe(['messaging_product' => 'whatsapp', 'call_id' => 'wacid.1', 'action' => 'terminate']);
});

it('turns calling errors into exceptions', function (int $code, string $class, bool $retryable): void {
    [$client] = fakeGraph([graphJson(graphError($code), 400)]);

    try {
        $client->calls()->terminate('wacid.1');
        $this->fail('No exception was thrown.');
    } catch (GraphException $exception) {
        expect($exception)->toBeInstanceOf($class)
            ->and($exception instanceof Retryable)->toBe($retryable);
    }
})->with([
    'not enabled' => [138000, CallingUnavailable::class, false],
    'SIP number' => [138018, CallingUnavailable::class, false],
    'uncallable' => [138001, RecipientUncallable::class, false],
    'concurrent limit' => [138002, CallRateLimitExceeded::class, true],
    'duplicate call' => [138003, CallInProgress::class, true],
    'connect timeout' => [138007, CallConnectionFailed::class, true],
    'no permission' => [138006, CallPermissionRequired::class, false],
    'permission request limit' => [138009, CallPermissionRequestLimitReached::class, false],
    'daily limit' => [138012, CallLimitReached::class, false],
    'already granted' => [138017, CallPermissionAlreadyGranted::class, false],
]);

it('reads a user\'s call with its offer and payloads', function (): void {
    $notification = parsedWebhook('call-connect-user-initiated-from-template');
    $call = $notification->calls()[0];

    expect($call)->toBeInstanceOf(CallConnected::class)
        ->and($call->id)->toBe('wacid.ABGGFjFVU2AfAgo6V-Hc5eCgK5Gh')
        ->and($call->direction)->toBe(CallDirection::UserInitiated)
        ->and($call->isUserInitiated())->toBeTrue()
        ->and($call->user?->phone)->toBe('12185552828')
        ->and($call->user?->userId?->value)->toBe('US.13491208655302741918')
        ->and($call->user?->name)->toBe('Sheena Nelson')
        ->and($call->at?->getTimestamp())->toBe(1671644824)
        ->and($call instanceof CallConnected ? $call->session?->isOffer() : null)->toBeTrue()
        ->and($call instanceof CallConnected ? $call->session?->sdp : null)->toBe(OFFER)
        ->and($call instanceof CallConnected ? $call->ctaPayload : null)->toBe('order-4821')
        ->and($call instanceof CallConnected ? $call->deeplinkPayload : null)->toBe('summer-campaign')
        ->and($call->dedupeKey())->toBe('call:wacid.ABGGFjFVU2AfAgo6V-Hc5eCgK5Gh:connect')
        ->and($notification->changes()[0]->phoneNumberId())->toBe('436666719526789')
        ->and($notification->updates())->toBe($notification->calls());
});

it('reads the user\'s answer to a call you placed', function (): void {
    $call = parsedWebhook('call-connect-business-initiated-from-template')->calls()[0];

    expect($call)->toBeInstanceOf(CallConnected::class)
        ->and($call->isUserInitiated())->toBeFalse()
        ->and($call->user?->phone)->toBe('12185552828')
        ->and($call->user?->parentUserId?->value)->toBe('US.ENT.11815799212886844830')
        ->and($call instanceof CallConnected ? $call->session?->isOffer() : null)->toBeFalse();
});

it('reads how calls end', function (): void {
    $completed = parsedWebhook('call-terminate-from-template')->calls()[0];
    $failed = parsedWebhook('call-terminate-failed-from-template')->calls()[0];

    expect($completed)->toBeInstanceOf(CallTerminated::class)
        ->and($failed)->toBeInstanceOf(CallTerminated::class);

    assert($completed instanceof CallTerminated && $failed instanceof CallTerminated);

    expect($completed->outcome)->toBe(CallOutcome::Completed)
        ->and($completed->wasAnswered())->toBeTrue()
        ->and($completed->startedAt?->getTimestamp())->toBe(1671644824)
        ->and($completed->endedAt?->getTimestamp())->toBe(1671644944)
        ->and($completed->duration)->toBe(120)
        ->and($completed->callbackData)->toBe('TRx334DUDFTI4Mj')
        ->and($completed->errors)->toBe([])
        ->and($failed->outcome)->toBe(CallOutcome::Failed)
        ->and($failed->wasAnswered())->toBeFalse()
        ->and($failed->user?->userId?->value)->toBe('US.13491208655302741918')
        ->and($failed->errors[0]->code)->toBe(138021)
        ->and($failed->errors[0]->details)->toBe('The WhatsApp client terminated the call due to not receiving any media for a long time.');
});

it('reads call statuses, SIP calls, recordings and transcripts', function (): void {
    $status = parsedWebhook('call-status-from-template')->calls()[0];
    $created = parsedWebhook('call-created-from-template')->calls()[0];
    $recording = parsedWebhook('call-recording-available-from-template')->calls()[0];
    $transcript = parsedWebhook('call-transcription-available-from-template')->calls()[0];

    expect($status)->toBeInstanceOf(CallStatusUpdate::class)
        ->and($status instanceof CallStatusUpdate ? $status->status : null)->toBe(CallStatus::Ringing)
        ->and($status instanceof CallStatusUpdate ? $status->callbackData : null)->toBe('TRx334DUDFTI4Mj')
        ->and($status->user?->phone)->toBe('12185552828')
        ->and($status->user?->parentUserId?->value)->toBe('US.ENT.11815799212886844830')
        ->and($status->dedupeKey())->toBe('call:wacid.HBgLMTIxODU1NTI4MjgVAgARGCAyODRQIAFRoA:status:RINGING')
        ->and($created)->toBeInstanceOf(CallCreated::class)
        ->and($created->user?->name)->toBe('Sheena Nelson')
        ->and($recording instanceof CallRecordingAvailable ? $recording->recording->id : null)->toBe('1002764438271669')
        ->and($recording->user?->userId?->value)->toBe('US.13491208655302741918')
        ->and($transcript instanceof CallTranscriptionAvailable ? $transcript->transcript->mimeType : null)->toBe('application/json');
});

it('filters call events', function (): void {
    $connected = parsedWebhook('call-connect-user-initiated-from-template')->calls()[0];
    $status = parsedWebhook('call-status-from-template')->calls()[0];

    expect(Filter::call()->match($connected))->toBe([])
        ->and(Filter::call(CallTerminated::class)->match($connected))->toBeNull()
        ->and(Filter::call(CallStatusUpdate::class)->match($status))->toBe([])
        ->and(Filter::call()->match(firstMessage('audio')))->toBeNull();
});

it('reads Meta\'s transcript sample', function (): void {
    $transcript = Transcript::fromJson((string) json_encode([
        'metadata' => ['processed_at' => '2026-06-18T20:16:47Z', 'audio' => ['duration' => 21.76, 'sample_rate' => 16000, 'channels' => 2, 'audio_format' => 'stereo']],
        'transcript' => [
            'text' => "[Business] Hello, how about you? [Customer] Hey, I'm good. How are you?",
            'language' => 'en',
            'duration' => 21.76,
            'confidence' => 0.83,
            'segments' => [
                ['id' => 1, 'speaker' => 'Business', 'channel' => 0, 'start' => 1.16, 'end' => 2.44, 'text' => 'Hello, how about you?', 'confidence' => 0.85, 'words' => [
                    ['word' => 'Hello,', 'start' => 1.16, 'end' => 1.64, 'confidence' => 0.89, 'lang' => 'en'],
                ]],
                ['id' => 2, 'speaker' => 'Customer', 'channel' => 1, 'start' => 3.66, 'end' => 5.74, 'text' => "Hey, I'm good. How are you?", 'confidence' => 0.85, 'words' => []],
            ],
        ],
    ]));

    expect($transcript->language)->toBe('en')
        ->and($transcript->duration)->toBe(21.76)
        ->and($transcript->processedAt?->format('c'))->toBe('2026-06-18T20:16:47+00:00')
        ->and($transcript->segments)->toHaveCount(2)
        ->and($transcript->segments[0]->isBusiness())->toBeTrue()
        ->and($transcript->segments[0]->words[0]->word)->toBe('Hello,')
        ->and($transcript->segments[0]->words[0]->start)->toBe(1.16)
        ->and(array_map(static fn (TranscriptSegment $segment): string => $segment->text, $transcript->said(byBusiness: false)))->toBe(["Hey, I'm good. How are you?"])
        ->and(fn (): Transcript => Transcript::fromJson('not json'))->toThrow(Exception::class);
});

it('sends Meta\'s call button sample', function (): void {
    expect(CallButton::to(new User('14085551234', Bsuid::from('US.13491208655302741918')))
        ->body('You can call us on WhatsApp now for faster service!')
        ->displayText('Call on WhatsApp')
        ->ttl(100)
        ->payload('payload data')
        ->toArray())->toBe([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => '14085551234',
            'recipient' => 'US.13491208655302741918',
            'type' => 'interactive',
            'interactive' => [
                'type' => 'voice_call',
                'body' => ['text' => 'You can call us on WhatsApp now for faster service!'],
                'action' => ['name' => 'voice_call', 'parameters' => ['display_text' => 'Call on WhatsApp', 'ttl_minutes' => 100, 'payload' => 'payload data']],
            ],
        ])
        ->and(fn (): CallButton => CallButton::to('16505551234')->displayText(str_repeat('a', 21)))->toThrow(InvalidMessage::class)
        ->and(fn (): CallButton => CallButton::to('16505551234')->ttl(0))->toThrow(InvalidMessage::class);
});

it('defines and fills template call buttons', function (): void {
    expect(Button::voiceCall('Call Now', 1440)->toArray())->toBe(['type' => 'voice_call', 'text' => 'Call Now', 'ttl_minutes' => 1440])
        ->and(TemplateButton::voiceCall(ttlMinutes: 100, payload: 'payload data')->toArray())->toBe([
            'type' => 'button',
            'sub_type' => 'voice_call',
            'index' => '0',
            'parameters' => [
                ['type' => 'ttl_minutes', 'ttl_minutes' => 100],
                ['type' => 'payload', 'payload' => 'payload data'],
            ],
        ])
        ->and(TemplateButton::voiceCall()->toArray())->not->toHaveKey('parameters');
});

it('links to a call with a payload', function (): void {
    expect(CallLink::to('+1 (317) 555-1399'))->toBe('https://wa.me/call/13175551399')
        ->and(CallLink::to('13175551399', 'spring sale'))->toBe('https://wa.me/call/13175551399?biz_payload=spring+sale')
        ->and(fn (): string => CallLink::to('call me'))->toThrow(InvalidRequest::class);
});

it('tells voicemails from other audio', function (): void {
    $audio = firstMessage('audio');
    $voicemail = Webhook::parse(str_replace('wamid.HBgLMTY1MDM4Nzk0MzkVAgASGBQzQTRBNjU5OUFFRTAzODEwMTQ0RgA=', 'wacid.ABGGFjFVU2AfAgo6V-Hc5eCgK5Gh', webhookFixture('audio')))->messages()[0];

    expect($audio)->toBeInstanceOf(AudioMessage::class)
        ->and($audio instanceof AudioMessage ? $audio->isVoicemail() : null)->toBeFalse()
        ->and($voicemail instanceof AudioMessage ? $voicemail->isVoicemail() : null)->toBeTrue();
});

it('uploads voicemail announcements', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['id' => '938884519013664'])]);

    $id = $client->media()->uploadVoicemailAnnouncement(MediaFile::fromContents('ogg-bytes', 'greeting.ogg', 'audio/ogg'), 'Out of hours');
    $body = (string) $graph->request()->getBody();

    expect($id)->toBe('938884519013664')
        ->and($body)->toContain("name=\"use_case\"\r\n\r\ncall_voicemail_announcement\r\n")
        ->and($body)->toContain("name=\"description\"\r\n\r\nOut of hours\r\n")
        ->and(fn (): string => $client->media()->uploadVoicemailAnnouncement(MediaFile::fromContents('mp3', 'greeting.mp3', 'audio/mpeg')))
        ->toThrow(InvalidMedia::class, 'Ogg Opus');
});

it('fakes calls and call settings', function (): void {
    $whatsapp = new ClientFake;

    $call = $whatsapp->calls()->connect('+12185552828', Sdp::offer(OFFER), callbackData: 'ticket-7');
    $whatsapp->calls()->accept('wacid.incoming', Sdp::answer(OFFER));
    $whatsapp->calls()->reject('wacid.spam');
    $whatsapp->callSettings()->update(CallSettings::make()->enabled());
    $whatsapp->callSettings()->update(CallSettings::make()->callbackPermission());

    $whatsapp->calls()->assertCalled('12185552828', static fn (array $action): bool => $action['callbackData'] === 'ticket-7');
    $whatsapp->calls()->assertNotCalled('16505551234');
    $whatsapp->calls()->assertAccepted('wacid.incoming');
    $whatsapp->calls()->assertRejected('wacid.spam');
    $whatsapp->callSettings()->assertUpdated(static fn (CallSettings $settings): bool => $settings->callbackPermission === true);

    expect($call->id)->toBe('wacid.fake-1')
        ->and($whatsapp->callSettings()->retrieve()->enabled)->toBeTrue()
        ->and($whatsapp->callSettings()->retrieve()->callbackPermission)->toBeTrue()
        ->and(fn (): CallStarted => $whatsapp->calls()->failWith(GraphException::from(graphError(138006, 'No permission')['error'], 400))->connect('1', Sdp::offer(OFFER)))
        ->toThrow(CallPermissionRequired::class);
});

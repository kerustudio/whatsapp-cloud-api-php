# Calling

Let users call your business on WhatsApp, and call them back with their permission. The
package handles the signalling: settings, call permissions, placing, answering and ending
calls, and the call webhooks. The audio itself flows between WhatsApp and your WebRTC stack
or SIP server, which you bring.

- [Call settings](#call-settings)
- [Call permissions](#call-permissions)
- [Answering calls](#answering-calls)
- [Placing calls](#placing-calls)
- [Call webhooks](#call-webhooks)
- [Recording and transcription](#recording-and-transcription)
- [Voicemail](#voicemail)
- [Call buttons and links](#call-buttons-and-links)
- [SIP](#sip)
- [Errors](#errors)

## Call settings

Calling is off until you turn it on for the phone number. `CallSettings` sends only what you
set, so the rest of the number's settings stay as they are:

```php
use KeruStudio\WhatsAppCloudApi\Calling\CallHours;
use KeruStudio\WhatsAppCloudApi\Calling\CallSettings;
use KeruStudio\WhatsAppCloudApi\Calling\DayOfWeek;

$whatsapp->callSettings()->update(
    CallSettings::make()
        ->enabled()
        ->callbackPermission()
        ->showIconIn('UG', 'KE')
        ->hours(CallHours::in('Africa/Kampala')
            ->openOn([DayOfWeek::Monday, DayOfWeek::Tuesday, DayOfWeek::Wednesday, DayOfWeek::Thursday, DayOfWeek::Friday], '0800', '1700')
            ->open(DayOfWeek::Saturday, '0900', '1300')
            ->holiday('2026-12-25', '0000', '2359')),
);
```

| Method | Sets |
| --- | --- |
| `enabled(bool)` | Calling on or off. Off, the call icon is gone from your chat and profile. |
| `iconVisibility(CallIconVisibility)` | `DisableAll` hides the call icon, so users can't call unprompted. Call buttons still work. |
| `showIconIn(...$countries)` | Shows the call icon only to users from these countries. |
| `callbackPermission(bool)` | Asks users who call you for permission to call them back. |
| `permissionMode(CallPermissionMode)` | `UnlessPermissionRevoked` lets eligible numbers call users who haven't revoked permission. |
| `hours(CallHours)` | When users can call. Outside these hours their call doesn't ring. |
| `additionalCodecs(...$codecs)` | Offers G.711 (`AudioCodec::Pcma`, `Pcmu`) besides Opus. |
| `voicemail(Voicemail)` | See [Voicemail](#voicemail). |
| `sip(Sip)` | See [SIP](#sip). |

Each day can open at most twice, in stretches that don't overlap, and up to 20 holidays can
override the week. Call hours are replaced as a whole on each update.
`CallHours::always('Africa/Kampala')` takes calls at any time.

`retrieve()` reads the settings back. Its `restrictions` list any limits Meta placed on the
number's calling, such as after many users declined its calls:

```php
$settings = $whatsapp->callSettings()->retrieve();

$settings->enabled;                    // true
$settings->hours?->timezone;           // 'Africa/Kampala'
$settings->restrictions[0]?->type;     // CallingRestrictionType::BusinessInitiated
$settings->restrictions[0]?->expiresAt;
```

## Call permissions

Before calling a user, your business needs their permission. Within a conversation, ask
with a `CallPermissionRequest`. Outside one, send a template defined with
`->callPermissionRequest()`, in the marketing or utility category.

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\CallPermissionRequest;

$whatsapp->messages()->send(
    CallPermissionRequest::to('+16505551234')->body('Can we call you to arrange your delivery?'),
);
```

Users can be asked at most once a day and twice a week. Their answer arrives as a
`CallPermissionReply`: `isAccepted()`, `isPermanent`, `expiresAt` for a temporary permission,
and `isAutomatic()` when WhatsApp decided rather than the user, as for a revocation.

Check the permission and the limits on asking and calling before you act:

```php
$permission = $whatsapp->callPermissions()->retrieve('+16505551234');

if ($permission->canStartCall()) {
    // Place the call.
} elseif ($permission->canRequestPermission()) {
    // Ask again.
}

$permission->status();     // CallPermissionStatus::Temporary, Permanent or NoPermission
$permission->expiresAt;    // when a temporary permission ends
```

`retrieve()` takes a phone number, a BSUID or a `User`. Each of `$permission->actions`
reports whether it's allowed and its `limits`: the period, how many are allowed, how many
are used, and when the count resets.

## Answering calls

A user's call arrives as a `CallConnected` webhook carrying their SDP offer. Give the offer
to your WebRTC stack, and send back its answer:

```php
use KeruStudio\WhatsAppCloudApi\Calling\Sdp;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallConnected;

foreach ($notification->calls() as $call) {
    if ($call instanceof CallConnected && $call->isUserInitiated() && $call->session !== null) {
        $answer = $webrtc->answer($call->session->sdp);

        $whatsapp->calls()->preAccept($call->id, Sdp::answer($answer));
        $whatsapp->calls()->accept($call->id, Sdp::answer($answer));
    }
}
```

Pre-accepting is optional. It sets up the media connection while the call still rings, so
audio starts the moment you accept. `reject($callId)` declines a call, and
`terminate($callId)` ends one in progress, whoever placed it.

## Placing calls

With the user's permission, call them with your stack's offer. Their answer arrives in a
`CallConnected` webhook:

```php
$call = $whatsapp->calls()->connect('+16505551234', Sdp::offer($webrtc->offer()), callbackData: 'ticket-4821');

$call->id;  // 'wacid.HBgLMTIxODU1NTI4MjgVAgARGCAyODRQIAFRoA'
```

`CallStatusUpdate` webhooks follow the call as it rings, and is accepted or rejected. The
callback data comes back in the call's webhooks, so you can tie them to your own records.

Every call action takes a `messagingAccountId`, needed only when your token reaches more
than one messaging account on the number.

## Call webhooks

Subscribe your app to the `calls` webhook field. `$notification->calls()` lists the events,
and each has the call's `id`, the `user` on it, its `direction` and the time it happened:

| Event | When |
| --- | --- |
| `CallConnected` | A call is being set up, with the `session` to apply, and `ctaPayload` or `deeplinkPayload` from a call button or link. |
| `CallStatusUpdate` | A call you placed is `Ringing`, `Accepted` or `Rejected`. |
| `CallTerminated` | A call ended: its `outcome`, `startedAt`, `endedAt`, `duration` in seconds and any `errors`. |
| `CallCreated` | A SIP call was attempted. |
| `CallRecordingAvailable` | The call's `recording` is ready to download. |
| `CallTranscriptionAvailable` | The call's `transcript` is ready to download. |

Unanswered calls end as `CallOutcome::Completed`, with no start, end or duration.
`wasAnswered()` tells them apart.

With the router, `Filter::call()` matches every call event, and
`Filter::call(CallTerminated::class)` only those classes:

```php
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Routing\Router;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallTerminated;

$router = Router::make()->on(Filter::call(CallTerminated::class), function (CallTerminated $call): void {
    // Log the call's duration.
});
```

## Recording and transcription

Record or transcribe a call by passing `Recording` or `Transcription` when you accept or
place it. WhatsApp tells both people on the call first, in the announcement language,
followed by your purpose:

```php
use KeruStudio\WhatsAppCloudApi\Calling\Recording;
use KeruStudio\WhatsAppCloudApi\Calling\Transcription;

$whatsapp->calls()->accept(
    $call->id,
    Sdp::answer($answer),
    recording: Recording::enabled('quality assurance', 'en_US'),
    transcription: Transcription::enabled('quality assurance', 'en_US'),
);
```

When the call ends, a `CallRecordingAvailable` webhook brings the recording, as Ogg Opus
audio you can download for 7 days. A `CallTranscriptionAvailable` webhook brings the
transcript, as a JSON document `Transcript` reads:

```php
use KeruStudio\WhatsAppCloudApi\Calling\Transcript;

$transcript = Transcript::fromJson($whatsapp->media()->download($event->transcript)->contents());

$transcript->text;                    // the whole conversation
$transcript->said(byBusiness: false); // what the user said, segment by segment
$transcript->segments[0]->words;      // each word with its time and confidence
```

## Voicemail

Voicemail answers user calls you reject or don't answer in time, plays your announcement,
and records the caller. Upload the announcement as Ogg Opus audio under 60 seconds:

```php
use KeruStudio\WhatsAppCloudApi\Calling\Voicemail;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;

$announcement = $whatsapp->media()->uploadVoicemailAnnouncement(MediaFile::fromPath('greeting.ogg'));

$whatsapp->callSettings()->update(
    CallSettings::make()->voicemail(Voicemail::announce($announcement)->onReject()->afterRinging(20)),
);
```

`afterRinging()` takes up to 30 seconds. The voicemail arrives as an `AudioMessage` whose
`isVoicemail()` is true, and whose ID is the call's. Users can't call outside call hours, so
turn them off for voicemail to take every missed call.

## Call buttons and links

Within a conversation, a `CallButton` message invites the user to call:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\CallButton;

$whatsapp->messages()->send(
    CallButton::to('+16505551234')
        ->body('You can call us on WhatsApp now for faster service!')
        ->displayText('Call on WhatsApp')
        ->ttl(60)
        ->payload('order-4821'),
);
```

Outside one, define a template with a call button, and fill it when you send:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateButton;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Button;

TemplateDefinition::marketing('call_us', 'en')
    ->body(Body::text('You can call us on WhatsApp now for faster service!'))
    ->buttons(Button::voiceCall('Call Now', ttlMinutes: 1440));

Template::to('+16505551234')->name('call_us', 'en')->button(TemplateButton::voiceCall(payload: 'order-4821'));
```

The payload comes back as the call's `ctaPayload`. For websites, emails and QR codes,
`CallLink::to('+13175551399', 'spring-sale')` builds a `wa.me/call` link, whose payload
comes back as `deeplinkPayload`.

## SIP

To signal calls through your own SIP server instead, turn SIP on. The number's calls then
can't be placed or answered with `calls()`:

```php
use KeruStudio\WhatsAppCloudApi\Calling\Sip;
use KeruStudio\WhatsAppCloudApi\Calling\SipServer;

$whatsapp->callSettings()->update(
    CallSettings::make()->sip(Sip::enabled(SipServer::make('sip.example.com', 5061))->withWebhooks()),
);

$password = $whatsapp->callSettings()->retrieve(withSipPassword: true)->sip?->server?->password;
```

`withWebhooks()` also sends call webhooks for SIP calls, starting with `CallCreated`.
`keyExchange(SrtpKeyExchange::Sdes)` changes how SRTP keys are exchanged, which is DTLS by
default.

## Errors

Calling errors get their own exceptions. See [Errors and exceptions](errors.md):

```php
use KeruStudio\WhatsAppCloudApi\Exceptions\CallPermissionRequired;
use KeruStudio\WhatsAppCloudApi\Exceptions\CallRateLimitExceeded;

try {
    $whatsapp->calls()->connect('+16505551234', Sdp::offer($offer));
} catch (CallPermissionRequired) {
    $whatsapp->messages()->send(CallPermissionRequest::to('+16505551234'));
} catch (CallRateLimitExceeded) {
    // Retry with backoff.
}
```

## Testing

`ClientFake` records call actions and keeps call settings the way Meta does:

```php
$whatsapp = new ClientFake;

// ... run your code ...

$whatsapp->calls()->assertCalled('+16505551234');
$whatsapp->calls()->assertAccepted('wacid.incoming');
$whatsapp->callSettings()->assertUpdated(fn (CallSettings $settings): bool => $settings->enabled === true);
```

`failWith()` makes the next call action throw, such as a `CallPermissionRequired` built with
`GraphException::from()`.

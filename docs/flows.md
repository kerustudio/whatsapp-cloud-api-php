# Flows

WhatsApp Flows are forms of one or more screens that open inside WhatsApp: bookings, sign-ups,
surveys. This package builds their Flow JSON, manages them on your WhatsApp Business Account,
sends them, and reads the answers users submit.

- [Building Flow JSON](#building-flow-json)
- [Components](#components)
- [Dynamic values](#dynamic-values)
- [Creating and publishing flows](#creating-and-publishing-flows)
- [Sending a flow](#sending-a-flow)
- [Receiving the answers](#receiving-the-answers)
- [Flows with an endpoint](#flows-with-an-endpoint)
- [Flow events](#flow-events)

Managing flows needs the business account ID; see
[Create a client](../README.md#1-create-a-client).

## Building Flow JSON

A flow is a list of `Screen`s. Each screen has an ID, a title and its components; screens
lead to each other with actions, and the last one completes the flow.

```php
use KeruStudio\WhatsAppCloudApi\Flows\Json\Action;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\DatePicker;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Footer;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\RadioButtonsGroup;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\TextBody;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\TextInput;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\FlowDefinition;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Option;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Screen;

$booking = Screen::make('BOOKING')
    ->title('Book a massage')
    ->add(
        RadioButtonsGroup::make('service', 'Treatment', [
            Option::make('swedish', 'Swedish')->description('60 minutes'),
            Option::make('deep_tissue', 'Deep tissue')->description('90 minutes'),
        ])->required(),
        DatePicker::make('date', 'Date')->minDate(new DateTimeImmutable('tomorrow')),
        Footer::make('Continue', Action::navigate('CONFIRM', [
            'service' => Expression::form('service'),
            'date' => Expression::form('date'),
        ])),
    );

$confirm = Screen::make('CONFIRM')
    ->title('Your details')
    ->data('service', 'swedish')
    ->data('date', '2026-12-24')
    ->add(
        TextBody::make(Expression::concat('Booking ', Expression::data('service'), ' on ', Expression::data('date'))),
        TextInput::make('name', 'Your name')->required(),
        Footer::make('Book', Action::complete([
            'service' => Expression::data('service'),
            'date' => Expression::data('date'),
            'name' => Expression::form('name'),
        ])),
    )
    ->terminal();

$flowJson = FlowDefinition::make($booking, $confirm);
```

A screen that receives data declares each field with an example value, from which its type
is worked out: `->data('date', '2026-12-24')` declares a string. `terminal()` marks the
screens that can end the flow.

`FlowDefinition` checks Meta's documented rules as you build: text lengths, option counts,
unique screen IDs and input names, that navigation targets exist, that terminal screens end
with a footer, and that every feature exists in the Flow JSON version. It uses version 7.3
unless you choose another with `->version(FlowVersion::V7_0)`.

## Components

| Component | Purpose |
| --- | --- |
| `TextHeading`, `TextSubheading`, `TextBody`, `TextCaption`, `RichText` | Text, with `bold()`, `italic()` and `markdown()` where Meta allows them. |
| `TextInput`, `TextArea` | Free text; `TextInput` takes an `InputType` such as email, phone or number, and a `pattern()`. |
| `Dropdown`, `RadioButtonsGroup`, `CheckboxGroup` | Choices built from `Option`s, or from screen data. |
| `DatePicker` | A date, with `minDate()`, `maxDate()` and `unavailableDates()`. |
| `OptIn` | A checkbox for consent, with a `readMore()` action. |
| `EmbeddedLink` | A link that runs an action. |
| `Image` | A base64-encoded image. |
| `IfComponent`, `SwitchComponent` | Components shown depending on a condition or value. |
| `Footer` | The screen's main button. |
| `RawComponent` | Any other component, as an array, for components this package doesn't model yet. |

Inputs take `visible()` and `enabled()`, and `required()` where Meta has it (not on
`DatePicker`). Most labels and values accept an `Expression` as well as plain text.

Actions say what a footer, link or option does:

| Action | Does |
| --- | --- |
| `Action::navigate('SCREEN', $payload)` | Opens another screen, passing it data. |
| `Action::complete($payload)` | Ends the flow and sends the payload to you. |
| `Action::dataExchange($payload)` | Asks your endpoint what comes next. |
| `Action::updateData($payload)` | Changes the current screen's data. |
| `Action::openUrl($url)` | Opens a link. |

## Dynamic values

`Expression` writes Meta's `${…}` references:

| Expression | Flow JSON |
| --- | --- |
| `Expression::data('date')` | `${data.date}`, the screen's data |
| `Expression::form('name')` | `${form.name}`, what the user entered on this screen |
| `Expression::screenData('BOOKING', 'date')` | `${screen.BOOKING.data.date}` |
| `Expression::screenForm('BOOKING', 'service')` | `${screen.BOOKING.form.service}` |
| `Expression::concat('Hello ', Expression::form('name'))` | `` `'Hello ' ${form.name}` `` |
| `Expression::raw('...')` | Any expression, as written |

## Creating and publishing flows

```php
use KeruStudio\WhatsAppCloudApi\Flows\FlowCategory;

$created = $whatsapp->flows()->create('massage_booking', [FlowCategory::AppointmentBooking], $flowJson);

if (! $created->isValid()) {
    foreach ($created->validationErrors as $error) {
        error_log("{$error->error}: {$error->message}");
    }
}

$preview = $whatsapp->flows()->preview($created->id);
echo $preview->url;

$whatsapp->flows()->publish($created->id);
```

New flows are drafts: they can be sent with `draft()` for testing, and deleted. Publishing
makes a flow sendable to everyone. A published flow can't be deleted, only retired with
`deprecate()`, which can't be undone.

Change a flow's Flow JSON with `updateJson()`, which returns any problems Meta finds, or its
name, categories and endpoint with `update()`. Editing a published flow returns it to draft
until you publish it again; messages already sent keep the version they were sent with.
Some older flows can't be edited: clone them into a new flow instead.

```php
$errors = $whatsapp->flows()->updateJson($flowId, $flowJson);
$whatsapp->flows()->publish($flowId);

$copy = $whatsapp->flows()->create('massage_booking_v2', [FlowCategory::AppointmentBooking], cloneFlowId: $oldFlowId);
```

The preview link works in a browser for 30 days, for anyone who has it.
`$preview->interactive(flowToken: 'test')` returns a link where the flow can be filled in.

Other calls: `list()`, `retrieve()` (with the flow's status, validation errors and health),
`update()` for its name, categories or endpoint, `assets()`, `delete()` and `migrate()`
to copy flows from another business account.

## Sending a flow

Within the customer service window, send a flow message:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Flow;

$whatsapp->messages()->send(
    Flow::to('+16505551234')
        ->header('Book your massage')
        ->body('Pick a treatment and a date, and we will confirm your booking.')
        ->flowId($flowId)
        ->cta('Book now')
        ->token('booking:A1042')
        ->navigate('BOOKING'),
);
```

`token()` is your identifier for this session: it comes back with the answers and in every
request to your endpoint. Name the first screen with `navigate()`, optionally with its data,
or let your endpoint choose it with `dataExchange()`. Add `draft()` to test a flow that
isn't published yet.

Outside the window, send a template with a flow button. Define the button with
`Button::flow('Book now', $flowId, 'BOOKING')`, and fill it in when sending:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateButton;

$whatsapp->messages()->send(
    Template::to('+16505551234')
        ->name('book_a_massage', 'en_US')
        ->button(TemplateButton::flow(0, 'booking:A1042')),
);
```

## Receiving the answers

When the user completes the flow, a `FlowReply` message arrives with the payload of the
`complete` action. Route flows by their token:

```php
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Routing\Router;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\FlowReply;

$router = Router::make()->on(Filter::flow('booking:*'), function (FlowReply $reply): void {
    $token = $reply->flowToken();         // 'booking:A1042'
    $answers = $reply->response;          // ['service' => 'swedish', 'date' => '2026-12-24', …]
});
```

## Flows with an endpoint

A flow whose screens depend on your data, such as free time slots, can ask your server
between screens. Mark the definition as using an endpoint and say which screens lead where:

```php
$flowJson = FlowDefinition::make($booking, $confirm)
    ->withEndpoint()
    ->route('BOOKING', 'CONFIRM')
    ->route('CONFIRM');

$whatsapp->flows()->update($flowId, endpointUri: 'https://example.com/flows/booking');
```

Then use `Action::dataExchange()` where the endpoint should answer. Requests to the endpoint
are encrypted with a 2048-bit RSA key pair of yours. Upload its public key for each phone
number that sends the flow:

```php
$whatsapp->phoneNumber()->setBusinessPublicKey($publicKeyPem);

$whatsapp->phoneNumber()->businessPublicKey()->isValid();
```

Decrypting requests and encrypting answers is the job of
[`kerustudio/whatsapp-flows-crypto-php`](https://github.com/kerustudio/whatsapp-flows-crypto-php),
which also generates the key pair, verifies the request signature and answers Meta's health
checks.

## Flow events

Subscribe to the `flows` webhook field to hear when a flow's status changes or its endpoint
misbehaves. Each event arrives as a `FlowEvent`:

```php
use KeruStudio\WhatsAppCloudApi\Webhooks\Flows\FlowEvent;

$router = Router::make()->on(Filter::of(FlowEvent::class), function (FlowEvent $event): void {
    if ($event->event === FlowEvent::ENDPOINT_ERROR_RATE) {
        error_log("Flow {$event->flowId}: {$event->errorRate}% of endpoint requests failed");
    }
});
```

Events are `FLOW_STATUS_CHANGE` (with `oldStatusValue` and `newStatusValue`),
`CLIENT_ERROR_RATE`, `ENDPOINT_ERROR_RATE`, `ENDPOINT_LATENCY` and `ENDPOINT_AVAILABILITY`.
An unhealthy endpoint gets a flow throttled or blocked until it recovers.

# WhatsApp Cloud API for PHP

A fluent, framework-agnostic client for Meta's WhatsApp Cloud API. Build messages with
immutable builders that check Meta's rules before anything is sent, receive webhooks as
typed objects, and route them to handlers.

> An open-source community package by [Keru Studios](https://github.com/kerustudio), built on Meta's official WhatsApp Cloud API.

```php
use KeruStudio\WhatsAppCloudApi\Messages\Text;
use KeruStudio\WhatsAppCloudApi\WhatsApp;

$whatsapp = WhatsApp::client($accessToken, $phoneNumberId);

$whatsapp->messages()->send(Text::to('+16505551234')->body('Your table for 4 is booked for 7:30 pm.'));
```

## What it covers

- **Messages**: text, media, location, contacts, reactions, stickers, and interactive
  messages: reply buttons, lists, call-to-action links, flows, carousels, location and
  contact requests.
- **Templates**: send any template, and define, create, edit and delete them, with Meta's
  component rules checked before review. The Template Library, comparison, archiving,
  migration and template groups.
- **Webhooks**: signature verification, the subscription challenge, and typed messages,
  statuses, account events and WhatsApp Business app echoes and history, sent to handlers by
  a router.
- **Identity**: phone numbers, business-scoped user IDs (BSUIDs) and usernames, wherever
  Meta accepts them.
- **Groups**: create and manage groups, invite links, join requests and group messages.
- **Flows**: a Flow JSON builder, flow management, sending and answers, and the
  endpoint's public key. The encrypted data endpoint itself is handled by
  [`kerustudio/whatsapp-flows-crypto-php`](https://github.com/kerustudio/whatsapp-flows-crypto-php).
- **Commerce**: catalog and product messages, commerce settings and address messages.
- **Calling**: call settings, call permissions, placing and answering calls, recording,
  transcription, voicemail, call buttons and the call webhooks.
- **Payments**: order details and order status messages for India and Brazil, payment
  lookups, refunds, payment templates and payment configurations.
- **Analytics**: messages, spend with volume tiers, calls, templates, template groups and
  groups.
- **Marketing Messages API**: optimized marketing sends, creative optimizations, max prices,
  reach estimates, and click and landing page webhooks.
- **Phone numbers and accounts**: display names, webhook callback overrides and
  subscriptions, QR codes, Official Business Account requests, India's compliance
  information, payload encryption, the account's details and activity, scheduled campaigns
  and Click to WhatsApp welcome sequences.
- **Tech Providers and Solution Partners**: a partner client for Embedded Signup, customer
  business accounts and their users, phone numbers, pre-verified numbers, multi-partner
  solutions, migrations, lines of credit, Marketing Messages Lite onboarding and message
  history.
- **Testing**: a `ClientFake` and a `PartnerClientFake`, so your own tests never call Meta.

It talks to Graph API **v27.0** unless you choose another version.

## Requirements

- PHP 8.2 or newer
- Any [PSR-18](https://www.php-fig.org/psr/psr-18/) HTTP client. Guzzle is used
  automatically when it is installed.

## Installation

```bash
composer require kerustudio/whatsapp-cloud-api-php guzzlehttp/guzzle
```

Leave Guzzle out if your application already has a PSR-18 client; see
[Using another HTTP client](#using-another-http-client).

## Getting started

### 1. Create a client

You need a system user access token and the ID of your business phone number, both from
your app in the Meta developer dashboard. Keep them in your configuration, not in code.

```php
use KeruStudio\WhatsAppCloudApi\WhatsApp;

$whatsapp = WhatsApp::client(
    accessToken: $accessToken,
    phoneNumberId: $phoneNumberId,
    businessAccountId: $businessAccountId,
);
```

The business account ID is optional. Without it, everything still works except the
account-level resources: templates, flows, the phone number list and payment
configurations.

### 2. Send messages

Each message type has a builder. Every method returns a changed copy, so a builder can be
reused as a starting point.

```php
use KeruStudio\WhatsAppCloudApi\Messages\Document;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ReplyButtons;
use KeruStudio\WhatsAppCloudApi\Messages\Template;

$whatsapp->messages()->send(
    ReplyButtons::to('+16505551234')
        ->body('Would you like to confirm your booking?')
        ->button('confirm', 'Confirm')
        ->button('cancel', 'Cancel'),
);

$whatsapp->messages()->send(
    Document::to('+16505551234')
        ->media('https://example.com/invoices/1042.pdf')
        ->filename('invoice-1042.pdf')
        ->caption('Your invoice'),
);

$whatsapp->messages()->send(
    Template::to('+16505551234')
        ->name('order_confirmation', 'en_US')
        ->body(['first_name' => 'Asha', 'order_number' => 'A1042']),
);
```

`send()` returns a `SendResponse` whose `messageId` matches the status webhooks for that
message. A rule broken in a builder, such as a fourth reply button, throws
`InvalidMessage` before any request is made.

Recipients can be a phone number, a BSUID, a `User` from a webhook or a `Group`:

```php
use KeruStudio\WhatsAppCloudApi\Identity\User;

Text::to('US.13491208655302741918');            // a BSUID
Text::to(User::withPhone('+16505551234'));
Text::to($incomingMessage->chat());             // reply in the chat it came from
```

Upload a file once and send it by ID:

```php
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Messages\Image;

$menu = $whatsapp->media()->upload(MediaFile::fromPath(__DIR__.'/menu.jpg'));

$whatsapp->messages()->send(Image::to('+16505551234')->media($menu)->caption("Today's menu"));
```

### 3. Receive webhooks

Meta checks your webhook URL with a GET request, then POSTs every update with a signature.
`Webhook` handles both; the `Router` sends each update to the first handler whose filter
matches. The verify token is one you choose when subscribing; the app secret is in your
app's basic settings.

```php
use KeruStudio\WhatsAppCloudApi\Messages\Text;
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Routing\Router;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\TextMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\MessageStatus;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\Status;
use KeruStudio\WhatsAppCloudApi\Webhooks\Webhook;

// GET: answer the subscription check with the query parameters Meta sent.
echo Webhook::challenge($query, $verifyToken);

// POST: check the raw body against the X-Hub-Signature-256 header, then parse it.
$notification = Webhook::verifyAndParse($rawBody, $signatureHeader, $appSecret);

Router::make()
    ->on(Filter::text('menu'), fn (TextMessage $message) => $whatsapp->messages()->send(
        Text::to($message->chat())->body('Here is our menu: https://example.com/menu'),
    ))
    ->on(Filter::startsWith('order'), fn (TextMessage $message) => $whatsapp->messages()->send(
        Text::to($message->chat())->body('Send your order number, such as A1042.'),
    ))
    ->on(Filter::status(MessageStatus::Failed), fn (Status $status) => error_log("Message {$status->messageId} failed"))
    ->fallback(fn (IncomingMessage $message) => $whatsapp->messages()->markAsRead($message->id))
    ->dispatch($notification);
```

`verifyAndParse()` throws `InvalidWebhook` when the signature is wrong; answer such
requests with HTTP 403. Reply to Meta with HTTP 200 quickly: if handling takes time, queue
the updates and handle them after responding.

See [Receiving webhooks](docs/webhooks.md) for every filter and update type. Without the
router, read the parts directly: `$notification->messages()`,
`statuses()`, `groupEvents()`, `payments()` or everything in order with `updates()`.

## Guides

- [Sending messages](docs/messages.md): text, media, locations, contacts, reactions,
  interactive messages, replies, read receipts and groups
- [Templates](docs/templates.md): sending them, and defining and managing them
- [Receiving webhooks](docs/webhooks.md): verification, the router, filters and every
  update type
- [Flows](docs/flows.md): building Flow JSON, publishing, sending and endpoints
- [Groups, BSUIDs and usernames](docs/groups.md)
- [Commerce](docs/commerce.md): catalogs, products, orders and addresses
- [Calling](docs/calling.md): call settings, permissions, placing and answering calls,
  recording, voicemail and call webhooks
- [Payments](docs/payments.md): orders in India and Brazil, refunds and configurations
- [Analytics](docs/analytics.md): messages, pricing, calls, templates and groups
- [Marketing Messages API](docs/marketing-messages.md): sending, creative optimizations,
  max prices and click tracking
- [Phone numbers and business accounts](docs/accounts.md): display names, webhook
  callback URLs, QR codes, Official Business Account, compliance, payload encryption and
  welcome sequences
- [Tech Providers and Solution Partners](docs/partners.md): Embedded Signup, customer
  accounts, pre-verified numbers, multi-partner solutions and lines of credit
- [Testing with fakes](docs/testing.md)
- [Errors and exceptions](docs/errors.md)
- [Client setup and API versions](docs/configuration.md)

## Handling errors

Every exception the package throws implements
`KeruStudio\WhatsAppCloudApi\Exceptions\WhatsAppException`. Errors from Meta are
`GraphException`s, and the ones worth handling on their own have their own class, chosen
by Meta's error code:

```php
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\OutsideCustomerServiceWindow;
use KeruStudio\WhatsAppCloudApi\Exceptions\RateLimitExceeded;

try {
    $whatsapp->messages()->send($message);
} catch (OutsideCustomerServiceWindow) {
    // More than 24 hours since the user last wrote: send a template instead.
} catch (RateLimitExceeded $exception) {
    // Retry later.
} catch (GraphException $exception) {
    error_log("{$exception->getCode()}: {$exception->getMessage()} ({$exception->fbtraceId})");
}
```

Others include `AccessTokenExpired`, `RecipientUnreachable`, `TemplateNotFound`,
`TemplateParametersMismatch`, `MarketingOptedOut` and `ThroughputExceeded`; see
[`src/Exceptions`](src/Exceptions) for the full list. Mistakes caught before sending throw
`InvalidMessage` (messages) or `InvalidRequest` (other calls). See
[Errors and exceptions](docs/errors.md) for every class and when to retry.

## Testing your code

Type-hint `ClientContract` in your code and give it a `ClientFake` in tests. The fake
records what you send and answers like Meta, without any HTTP.

```php
use KeruStudio\WhatsAppCloudApi\Messages\Text;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;

$whatsapp = new ClientFake;

(new BookingNotifier($whatsapp))->confirm($booking);

$whatsapp->assertSent(Text::class, fn (Text $text) => str_contains($text->getBody(), '7:30 pm'));
$whatsapp->assertSentTo('+16505551234');
```

Each resource has a fake too, such as `$whatsapp->templates()` or `$whatsapp->payments()`,
which keeps what you create in memory. `failNextWith()` makes the next call throw, to test
your error handling. See [Testing with fakes](docs/testing.md).

## Configuration

`WhatsApp::client()` covers the common case. For anything else, use the factory:

```php
use KeruStudio\WhatsAppCloudApi\WhatsApp;

$whatsapp = WhatsApp::factory()
    ->withAccessToken($accessToken)
    ->withPhoneNumberId($phoneNumberId)
    ->withBusinessAccountId($businessAccountId)
    ->withAppId($appId)                 // needed for resumable uploads, used for template media
    ->withApiVersion('v27.0')
    ->withHttpHeader('X-Request-Source', 'billing')
    ->make();
```

### Using another HTTP client

Pass any PSR-18 client with its PSR-17 request and stream factories:

```php
$whatsapp = WhatsApp::factory()
    ->withAccessToken($accessToken)
    ->withPhoneNumberId($phoneNumberId)
    ->withHttpClient($psr18Client, $requestFactory, $streamFactory)
    ->make();
```

See [Client setup and API versions](docs/configuration.md) for timeouts, several phone
numbers and what each setting unlocks.

## Contributing

```bash
composer install
composer test        # Pint, Rector, PHPStan (level max) and Pest
```

Every format the package sends or reads is checked against Meta's documentation.

## Security

Please report vulnerabilities through
[GitHub security advisories](https://github.com/kerustudio/whatsapp-cloud-api-php/security/advisories/new)
rather than public issues.

## License

MIT. See [LICENSE](LICENSE).

## Disclaimer

This is a community package, maintained by Keru Studios. It is not affiliated with,
endorsed by or sponsored by Meta Platforms, Inc. WhatsApp and Meta are trademarks of Meta
Platforms, Inc.

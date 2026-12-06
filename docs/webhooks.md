# Receiving webhooks

Meta tells you about messages users send, the delivery of yours and changes to your account
by POSTing JSON to your webhook URL. `Webhook` verifies and parses it into typed objects, and
the `Router` sends each one to the handler you choose.

- [Verifying requests](#verifying-requests)
- [Reading a notification](#reading-a-notification)
- [Routing updates](#routing-updates)
- [Filters](#filters)
- [Captured values](#captured-values)
- [Incoming messages](#incoming-messages)
- [Message statuses](#message-statuses)
- [Downloading media](#downloading-media)
- [Account events](#account-events)
- [Skipping duplicates](#skipping-duplicates)

## Verifying requests

When you subscribe, Meta checks the URL with a GET request carrying a challenge. Answer it
with the query parameters and the verify token you chose:

```php
use KeruStudio\WhatsAppCloudApi\Webhooks\Webhook;

echo Webhook::challenge($query, $verifyToken);
```

`challenge()` throws `InvalidWebhook` when the token doesn't match; answer with HTTP 403.

Every POST is signed with your app secret in the `X-Hub-Signature-256` header. Check it
against the raw request body, before any JSON decoding:

```php
$notification = Webhook::verifyAndParse($rawBody, $signatureHeader, $appSecret);
```

`verifyAndParse()` throws `InvalidWebhook` for a missing or wrong signature; answer such
requests with HTTP 403. To check the signature yourself and parse later, use
`Webhook::hasValidSignature()` and `Webhook::parse()`.

Answer Meta with HTTP 200 as soon as you can. Meta retries notifications that fail or time
out for up to 7 days, so slow handlers lead to duplicates: queue the raw body and handle it after
responding when handling takes time. Messages and statuses carry IDs you can use to skip
duplicates.

## Reading a notification

A `Notification` holds every update Meta batched into one request:

```php
foreach ($notification->messages() as $message) {
    // IncomingMessage subclasses: TextMessage, ImageMessage, ButtonReply…
}

foreach ($notification->statuses() as $status) {
    // Status: sent, delivered, read, played or failed
}
```

| Method | Returns |
| --- | --- |
| `messages()` | Messages users sent. |
| `statuses()` | Status updates for messages you sent. |
| `payments()` | Payment status updates. See [Payments](payments.md). |
| `groupEvents()` | Group lifecycle, participant and settings events. See [Groups](groups.md). |
| `calls()` | Call events and the statuses of calls you placed. See [Calling](calling.md#call-webhooks). |
| `errors()` | Errors Meta reports outside a message or status. |
| `templateStatusUpdates()`, `templateQualityUpdates()`, `templateCategoryUpdates()`, `templateComponentsUpdates()` | Template events. |
| `phoneNumberQualityUpdates()`, `phoneNumberNameUpdates()`, `usernameUpdates()`, `flowEvents()` | Account events. |
| `accountUpdates()`, `accountAlerts()`, `accountReviewUpdates()`, `businessCapabilityUpdates()`, `securityUpdates()`, `partnerSolutionUpdates()` | Account events. See [Account events](#account-events). |
| `echoes()`, `historyChunks()`, `historyMedia()`, `contactSyncs()` | Updates from the WhatsApp Business app. See [WhatsApp Business app](#whatsapp-business-app). |
| `userPreferences()` | Users stopping or resuming your marketing messages. |
| `automaticEvents()` | Leads and purchases Meta detected in Click to WhatsApp ad chats. |
| `updates()` | All of the above, in the order Meta sent them. |
| `changes()` | Every change as Meta sent it, including fields this package doesn't parse. |

One webhook can hold updates for several of your phone numbers. To reply from the number a
message came to, read the updates change by change:

```php
foreach ($notification->changes() as $change) {
    foreach ($change->updates() as $update) {
        // $change->phoneNumberId() is the business number this update came to.
    }
}
```

`phoneNumberId()` is null for account events, which belong to the business account.

## Routing updates

The router tries its routes in the order you add them and gives each update to the first
whose filter matches. Incoming messages that no route matches go to the fallback; other
updates no route matches are skipped.

```php
use KeruStudio\WhatsAppCloudApi\Messages\Text;
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Routing\Router;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ButtonReply;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\TextMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\MessageStatus;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\Status;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateStatusUpdate;

$router = Router::make()
    ->on(Filter::text('menu', 'hi', 'hello')->direct(), fn (TextMessage $message) => $whatsapp->messages()->send(
        Text::to($message->chat())->body('Here is our menu: https://example.com/menu'),
    ))
    ->on(Filter::button('confirm_*'), fn (ButtonReply $reply) => $whatsapp->messages()->send(
        Text::to($reply->chat())->body('Confirmed, see you soon!'),
    ))
    ->on(Filter::status(MessageStatus::Failed), fn (Status $status) => error_log("Message {$status->messageId} failed"))
    ->on(Filter::of(TemplateStatusUpdate::class), fn (TemplateStatusUpdate $update) => error_log(
        "Template {$update->templateName} is now {$update->event}",
    ))
    ->fallback(fn (IncomingMessage $message) => $whatsapp->messages()->markAsRead($message->id));

$handled = $router->dispatch($notification);
```

A handler may type its first argument as the class its filter lets through, such as
`TextMessage` for `Filter::text()`. `dispatch()` returns how many updates were handled, and
`handle()` routes a single update. Exceptions from handlers are not caught.

## Filters

| Filter | Lets through |
| --- | --- |
| `Filter::text('menu', 'hi')` | Text messages equal to one of the texts, ignoring case and surrounding spaces. |
| `Filter::startsWith('order')` | Text messages starting with the prefix, ignoring case. |
| `Filter::matches('/^order\s+(?<number>A\d+)$/i')` | Text messages matching the pattern, capturing its named groups. |
| `Filter::button('confirm_*')` | Reply button taps and template quick replies whose ID or payload fits; `*` stands for anything. |
| `Filter::listReply('ship_*')` | List picks whose row ID fits. |
| `Filter::flow('booking:*')` | Completed flows whose flow token fits. |
| `Filter::media()`, `location()`, `order()` | Media, locations, and carts sent from your catalog. |
| `Filter::reaction('👍')` | Reactions, optionally only with the given emojis. |
| `Filter::message()` | Any incoming message. |
| `Filter::status(MessageStatus::Failed)` | Statuses of your messages, optionally only the given ones. |
| `Filter::payment('BM345A-12')` | Payment updates, optionally only for the given order references. |
| `Filter::of(FlowEvent::class)` | Updates of the given classes. |
| `Filter::when(fn (Update $update): bool => …)` | Updates your callback accepts. |
| `Filter::everything()` | Every update. |

Narrow and combine them:

```php
use KeruStudio\WhatsAppCloudApi\Identity\User;

Filter::text('menu')->direct();                            // not in a group
Filter::message()->inGroup();                              // in any group
Filter::message()->inGroup($groupId);                      // in this group
Filter::startsWith('order')->from(User::withPhone('+16505551234'));
Filter::button('confirm_*')->or(Filter::text('yes', 'confirm'));
Filter::media()->and(Filter::not(Filter::message()->inGroup()));
Filter::all(Filter::message()->direct(), Filter::not(Filter::text('stop')));
Filter::oneOf(Filter::location(), Filter::text('where are you'));
```

## Captured values

`Filter::matches()` passes the pattern's named groups to the handler as its second argument,
and filters combined with `and()` or `all()` pass all their captures. To type them, give the
handler a docblock: an invokable class reads best.

```php
use KeruStudio\WhatsAppCloudApi\Contracts\ClientContract;

final readonly class ShowOrder
{
    public function __construct(private ClientContract $whatsapp) {}

    /**
     * @param  array{number: string}  $captures
     */
    public function __invoke(TextMessage $message, array $captures): void
    {
        $this->whatsapp->messages()->send(
            Text::to($message->chat())->body("Order {$captures['number']} ships tomorrow."),
        );
    }
}

$router = Router::make()->on(Filter::matches('/^order\s+(?<number>A\d+)$/i'), new ShowOrder($whatsapp));
```

## Incoming messages

Every incoming message extends `IncomingMessage`:

| Property or method | Meaning |
| --- | --- |
| `id` | The message's `wamid`, for replies, reactions and read receipts. |
| `from` | The sender as a `User`: `phone` (when shared), `userId` (BSUID), `username` and `name`. |
| `group` | The `Group` it was sent in, if any; see `isInGroup()`. |
| `chat()` | Where a reply goes: the group, or else the sender. |
| `sentAt` | When it was sent, in UTC. |
| `repliesTo()` | The ID of the message it replies to, if any. |
| `referral` | The ad the user came from, for click-to-WhatsApp ads. |
| `raw` | The message as Meta sent it. |

Each type adds its own fields:

| Class | Fields |
| --- | --- |
| `TextMessage` | `body` |
| `ImageMessage`, `VideoMessage`, `AudioMessage`, `DocumentMessage`, `StickerMessage` | `media` (and `filename`, `voice` or `animated`) |
| `LocationMessage` | `latitude`, `longitude`, `name`, `address` |
| `ContactsMessage` | `contacts` |
| `ReactionMessage` | `messageId`, `emoji`; `isRemoval()` |
| `ButtonReply` | `buttonId`, `title`: a reply button tap |
| `ButtonMessage` | `text`, `payload`: a template quick reply tap |
| `ListReply` | `rowId`, `title`, `description` |
| `FlowReply` | `response`, `flowToken()`. See [Flows](flows.md). |
| `OrderMessage` | `catalogId`, `items`, `text`. See [Commerce](commerce.md). |
| `AddressReply`, `CallPermissionReply`, `PaymentMethodReply` | See [Commerce](commerce.md) and [Payments](payments.md). |
| `EditMessage`, `RevokeMessage` | A user edited or deleted a message: `originalMessageId`, and `edited` for edits. |
| `SystemMessage` | A user changed their number or BSUID. |
| `UnsupportedMessage` | A type WhatsApp can't deliver to the API, with `errors`. |
| `UnknownMessage` | A type this package doesn't parse yet; read `raw`. |

## Message statuses

Statuses tell you how a message you sent is doing. A message may go `sent`, `delivered`,
`read` (or `played` for voice messages), or `failed`.

```php
foreach ($notification->statuses() as $status) {
    if ($status->isFailed()) {
        foreach ($status->errors as $error) {
            error_log("{$status->messageId} failed: {$error->code} {$error->title}");
        }

        continue;
    }

    if ($status->is(MessageStatus::Read)) {
        // $status->at is when the user read it.
    }
}
```

`status()` returns the `MessageStatus`, or null for a status Meta added after this release;
`value` always holds Meta's spelling. `recipient` is the user, `group` the group for group
messages, and `pricing` and `conversation` say how the message is billed. Marketing
Messages API taps and landing page views come as `linkClicks()` and `landingPageViews()`, as
[the Marketing Messages guide](marketing-messages.md#clicks-and-landing-page-views) shows. Each error in
`errors` turns into the exception the same error would throw when sending with
`toException()`.

## Downloading media

Media users send arrives as a reference you can download for 7 days. Pass it to
`download()`; the file's hash is checked against the one Meta sent.

```php
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\DocumentMessage;

$router = Router::make()->on(Filter::of(DocumentMessage::class), function (DocumentMessage $document) use ($whatsapp): void {
    $whatsapp->media()->download($document->media)->saveTo('/var/uploads/'.basename($document->filename ?? $document->id));
});
```

`saveTo()` streams the file to disk and removes it again if the hash doesn't match;
`contents()` returns it as a string. Both throw `MediaIntegrityFailure` on a mismatch.
`download()` also takes a media ID or the result of `media()->retrieve()`.

## Account events

Subscribe your app to the fields you need in the Meta developer dashboard. Besides
`messages`, the package parses:

| Field | Class |
| --- | --- |
| `message_template_status_update` | `TemplateStatusUpdate`: approved, rejected, paused or disabled, with the reason. |
| `message_template_quality_update` | `TemplateQualityUpdate`: `previous()` and `new()` quality ratings. |
| `template_category_update` | `TemplateCategoryUpdate` |
| `message_template_components_update` | `TemplateComponentsUpdate` |
| `phone_number_quality_update`, `phone_number_name_update` | `PhoneNumberQualityUpdate`, `PhoneNumberNameUpdate` |
| `business_username_updates` | `UsernameUpdate`. See [Groups, BSUIDs and usernames](groups.md). |
| `flows` | `FlowEvent`: status changes and endpoint health alerts. See [Flows](flows.md). |
| `group_lifecycle_update`, `group_participants_update`, `group_settings_update`, `group_status_update` | `GroupEvent` subclasses. See [Groups](groups.md). |
| `payment_configuration_update` | `PaymentConfigurationUpdate`. See [Payments](payments.md). |
| `account_update` | `AccountUpdate`: deletions, restrictions, violations, bans, partner changes, pricing and calling eligibility. |
| `account_alerts` | `AccountAlert`: messaging limit, Official Business Account and profile photo alerts. |
| `account_review_update` | `AccountReviewUpdate`: the account's policy review decision. |
| `business_capability_update` | `BusinessCapabilityUpdate`: the portfolio's messaging and phone number limits. |
| `security` | `SecurityUpdate`: two-step verification PIN changes and reset requests. |
| `partner_solutions` | `PartnerSolutionUpdate`: multi-partner solutions created or updated. |
| `user_preferences` | `UserPreferenceUpdate`: users stopping or resuming marketing messages. |
| `automatic_events` | `AutomaticEvent`: leads and purchases in Click to WhatsApp ad chats. |

`AccountUpdate` fills only the details of its event. `type()` gives the event as an
`AccountEvent`, and `is()` checks for one:

```php
use KeruStudio\WhatsAppCloudApi\Webhooks\Account\AccountEvent;

foreach ($notification->accountUpdates() as $update) {
    match ($update->type()) {
        AccountEvent::AccountRestricted => $alerts->restricted($update->restrictions),
        AccountEvent::PartnerRemoved => $clients->disconnect($update->account?->businessAccountId),
        AccountEvent::CallingTierUpdated => $limits->calling($update->phoneNumber, $update->callingTier),
        default => null,
    };
}
```

Events Meta adds later keep their name in `event`, with `type()` returning null.

Purchase values in automatic events are in thousandths of the currency, so `25000` USD is
$25.

Account events carry no time of their own, so each has `at`: the time on the webhook entry
Meta sent it in.

Each can be routed with `Filter::of()`. For any other field, read
`$notification->changes('field_name')`, whose `value` is the change as Meta sent it.

## WhatsApp Business app

A business that uses the WhatsApp Business app and the Cloud API on the same number sends
three more fields:

| Field | Method | Returns |
| --- | --- | --- |
| `smb_message_echoes` | `echoes()` | `MessageEcho`: a message the business sent from the app, with the user it went `to`. |
| `history` | `historyChunks()` | `HistoryChunk`: part of the chat history the business shared when onboarding. |
| `history` | `historyMedia()` | `HistoryMessage`: the media of messages that arrived as placeholders. |
| `smb_app_state_sync` | `contactSyncs()` | `ContactSync`: a contact added, edited or removed in the app. |

An echo's `message` is read like a user's message, with a null `from`, and echoes never
appear in `messages()`:

```php
foreach ($notification->echoes() as $echo) {
    $inbox->recordOutgoing($echo->to, $echo->message);
}
```

History arrives in chunks, which may come out of order. Each holds threads, one per user,
and each message says whether the business sent it:

```php
foreach ($notification->historyChunks() as $chunk) {
    if ($chunk->isDeclined()) {
        continue;
    }

    foreach ($chunk->threads as $thread) {
        foreach ($thread->messages as $message) {
            $inbox->import($thread->user, $message->message, $message->fromBusiness, $message->status);
        }
    }
}
```

Media messages arrive with type `media_placeholder` (`isMediaPlaceholder()`). Those sent
within 14 days of onboarding follow later in `historyMedia()`, with the placeholder's message
ID.

## Skipping duplicates

Meta retries a webhook until it gets a 200, for up to 7 days, and may send an update more
than once. Every update has a `dedupeKey()` that stays the same each time Meta sends it, so
you can skip the ones you have handled:

```php
foreach (Webhook::parse($rawBody)->updates() as $update) {
    if ($handled->has($update->dedupeKey())) {
        continue;
    }

    $router->handle($update);
    $handled->add($update->dedupeKey());
}
```

`$handled` stands for your own store, such as a cache entry that expires after 7 days. Keys
use Meta's message ID where there is one, such as `message:wamid.…:text`, `echo:wamid.…:text`
or `history:wamid.…:image`; statuses also
include their status and recipient, so `sent`, `delivered` and each group member's `read`
are kept apart. Other updates are keyed by their content, including `at` for account
events.

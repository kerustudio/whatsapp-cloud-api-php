# WhatsApp Cloud API packages: design

A family of packages for Meta's WhatsApp Cloud API, built alongside our WhatsApp Flows crypto
packages so that one ecosystem sends a flow, serves its endpoint and receives its completion.

| | PHP | Rust |
|---|---|---|
| Core, no framework | `kerustudio/whatsapp-cloud-api-php` | crate name to be decided (`whatsapp-cloud-api` is taken) |
| Framework layer | `kerustudio/laravel-whatsapp-cloud-api` | Laravel for Rust integration |
| Flows crypto (exists) | `kerustudio/whatsapp-flows-crypto-php`, `kerustudio/laravel-whatsapp-flows-crypto` | `whatsapp-flows-crypto`, `laravel-whatsapp-flows-crypto` |

Build order: PHP core, Laravel layer, massage-pro adopts it (booking flow), then the Rust core and
its Laravel for Rust integration, mirroring the PHP API.

## Ground rules

- **Graph API v27.0 by default**, configurable per client.
- PHP 8.2+, Laravel 12 and 13. Same tooling and style as the crypto packages
  (openai-php/client + openai-php/laravel): Pest, PHPStan (strict), Pint, Rector.
- HTTP through PSR-18/PSR-17 with discovery, so any client works. Guzzle in dev only.
- Readonly response objects. Builders are immutable (every `with…` returns a copy).
- **Never key people by phone number alone.** Usernames let users hide their number; every
  messages webhook carries a business-scoped user ID (BSUID).
- New webhook types never crash parsing: unknown updates and message types arrive as `Unknown`
  objects with the raw payload.
- Facts come from Meta's OpenAPI spec (`facebook/openapi`, `business-messaging-api_v23.0.yaml`)
  and the docs, mirrored as Markdown in `.reference/` (gitignored). Newer features (usernames,
  BSUIDs) come from the docs, since the spec stops at v23.0.

## PHP core: `kerustudio/whatsapp-cloud-api-php`

Namespace `KeruStudio\WhatsAppCloudApi`.

```
src/
├── WhatsApp.php                  # WhatsApp::client($token, $phoneNumberId), WhatsApp::factory()
├── Factory.php                   # withToken, withPhoneNumberId, withBusinessAccountId,
│                                 # withApiVersion (default v27.0), withHttpClient, withBaseUri
├── Client.php                    # entry to every resource; immutable
├── Contracts/                    # ClientContract, TransporterContract, resource contracts
├── Transporters/                 # HttpTransporter (PSR-18), Payload, Headers, BaseUri, Response
├── Identity/
│   ├── User.php                  # phone (?), userId (BSUID), parentUserId (?), username (?), name (?)
│   ├── Bsuid.php                 # "CC." + up to 128 alphanumerics, e.g. US.13491208655302741918
│   ├── Group.php                 # Group::id('…'); ids are never guessed from strings
│   └── Recipient.php             # what a message goes to: phone, BSUID (or parent BSUID), User, Group
├── Messages/                     # fluent, immutable builders
│   ├── Message.php               # to(Recipient|string|User|Group), replyTo($messageId), toArray()
│   ├── Text.php                  # body, previewUrl
│   ├── Image.php, Video.php, Audio.php, Document.php, Sticker.php   # Media::id/url, caption, filename
│   ├── Location.php, LocationRequest.php, Contacts.php, Reaction.php, Address.php
│   ├── Interactive/              # Buttons, ListMessage (Section, Row), CtaUrl, MediaCarousel,
│   │                             # Flow, Product, ProductList
│   ├── Template/                 # Template, Header, Body, Button, Parameter
│   │                             # (text, currency, date_time, image, video, document, location,
│   │                             #  coupon code, flow, group invite)
│   └── Pin.php                   # groups only: pin or unpin, 1–30 days
├── Media/MediaSource.php         # Media::id(), Media::url(), Media::path(), Media::contents()
├── Resources/
│   ├── Messages.php              # send(), markAsRead(), typing() (typing indicator on read)
│   ├── MarketingMessages.php     # POST /{phone}/marketing_messages
│   ├── Media.php                 # upload(), info(), download(), delete()
│   ├── Templates.php             # list (paginated), get, create, update, delete
│   ├── Flows.php                 # list, create, updateJson (assets), publish, deprecate, delete, preview
│   ├── Groups.php                # create, list, get, update, delete, inviteLink, resetInviteLink,
│   │                             # removeParticipants, joinRequests → list / approve / reject
│   ├── PhoneNumbers.php          # list, get, register, deregister, requestCode, verifyCode, settings
│   ├── BusinessUsername.php      # get, set (transfer_action), delete, suggestions
│   ├── ContactBook.php           # check (present flag), delete — by BSUID
│   ├── BusinessProfile.php
│   ├── Subscriptions.php         # subscribed_apps on a WABA
│   ├── QrCodes.php               # message_qrdls
│   ├── Blocking.php              # block_users; accepts phones, BSUIDs and parent BSUIDs
│   └── Calls.php                 # later
├── Responses/                    # readonly DTOs + CursorPaginator (IteratorAggregate, lazy pages)
│   └── Messages/SendResponse.php # messageId, contact: input, phone (?), userId (?), parentUserId (?)
├── Webhooks/
│   ├── Webhook.php               # parse(body): list<Update>; verifyChallenge(); verifySignature()
│   │                             # (signatures via kerustudio/whatsapp-flows-crypto-php)
│   ├── Updates/
│   │   ├── MessageReceived.php   # message, sender: User, group: ?Group, business phone metadata
│   │   ├── StatusUpdated.php     # sent/delivered/read/failed, pricing, errors, group recipient
│   │   ├── FlowCompleted.php     # nfm_reply with decoded response_json and flow_token
│   │   ├── UserChangedNumber.php, UserChangedUserId.php   # system messages, with previous ids
│   │   ├── BusinessUsernameUpdated.php                    # approved, reserved, deleted (+ revoked)
│   │   ├── TemplateStatusUpdated.php, TemplateQualityUpdated.php, TemplateCategoryUpdated.php
│   │   ├── PhoneNumberQualityUpdated.php, PhoneNumberNameUpdated.php, AccountUpdated.php
│   │   ├── UserPreferencesUpdated.php                     # marketing opt-out / opt-in
│   │   ├── Groups/               # GroupCreated, GroupDeleted, ParticipantsJoined, ParticipantsLeft,
│   │   │                         # ParticipantsRemoved, JoinRequested, JoinRequestRevoked,
│   │   │                         # GroupSettingsUpdated, GroupSuspended, GroupSuspensionCleared
│   │   └── Unknown.php
│   └── Messages/                 # incoming: TextMessage, ImageMessage … StickerMessage,
│                                 # LocationMessage, ContactsMessage, ReactionMessage, ButtonReply,
│                                 # ListReply, OrderMessage, EditedMessage, RevokedMessage,
│                                 # UnsupportedMessage, UnknownMessage
├── Routing/                      # handlers for plain PHP
│   ├── Router.php                # Router::make()->on($filter, $handler)->fallback(…); dispatch()
│   └── Filter.php                # text, startsWith, matches, button, listReply, flow, media,
│                                 # location, reaction, status, of, when; direct, inGroup, from;
│                                 # and, or, all, oneOf, not
├── Flows/Json/                   # Flow JSON builder with our hard-won checks (see FLOW_IDEAS.md)
├── Enums/                        # MessageType, MessageStatus, MediaType, TemplateCategory,
│                                 # TemplateStatus, PricingCategory (incl. group_*), UsernameStatus…
├── Exceptions/
│   ├── GraphException.php        # message, type, code, subcode, details, fbtraceId, raw
│   ├── TransporterException.php, UnserializableResponse.php
│   └── named by Meta error code:
│       ├── OutsideCustomerServiceWindow   131047
│       ├── RecipientUnreachable           131026
│       ├── ThroughputExceeded             130429 (messages), 80007
│       ├── PairRateLimitExceeded          131056
│       ├── BsuidRecipientNotSupported     131062
│       ├── TemplateParametersMismatch     132000, 132012
│       ├── TemplateNotFound               132001
│       ├── TemplatePaused                 132015, 132016
│       ├── FlowBlocked / FlowThrottled    132068 / 132069
│       ├── MarketingOptedOut              131050
│       ├── DuplicateRequest               1752041
│       ├── AccessTokenExpired             190
│       └── UsernameUnavailable … UsernameChangeLimitReached   147001–147007, 130429/2655131
└── Testing/
    ├── ClientFake.php            # records sends; assertSent, assertSentTimes, assertNothingSent
    └── WebhookPayload.php        # builders for every update type, for handler tests
```

### Identity rules (from Meta's BSUID docs)

- Incoming messages carry `from_user_id` (BSUID) and maybe `profile.username`; `from` and `wa_id`
  are present only if the phone is shareable (messages in the last 30 days, or the contact book).
- Sending: `to` (phone), `recipient` (BSUID or parent BSUID), or both. With both, **the phone
  takes precedence** and the response omits `user_id`. `Recipient::forUser()` sends both when
  both are known, which Meta recommends because it keeps phone numbers coming in webhooks.
- One-tap, zero-tap and copy-code authentication templates can't go to a BSUID: builders refuse
  them before sending; Meta's error is 131062.
- `user_changed_number` and `user_changed_user_id` system messages carry the new ids plus
  `previous_user_id` and `previous_parent_user_id`.

### Groups rules (from Meta's Groups docs)

- Official Business Accounts only; up to 8 participants per group, 10,000 groups per number.
- No adding participants: send the invite link, or the `group_invite_link` utility template.
- Messages to groups: `"recipient_type": "group", "to": "<GROUP_ID>"`. Only text, media, text and
  media templates, pin/unpin and mark-as-read. **No interactive messages.** Builders allowed in
  groups implement `SendableToGroup`; everything else throws `UnsupportedInGroups` before sending.
- Inbound group messages carry `group_id`; the sender is `from_user_id`. Statuses carry
  `recipient_type: group` and the participant, and may be aggregated.

### Usage

```php
$whatsapp = WhatsApp::client($token, $phoneNumberId);

$whatsapp->messages()->send(Text::to('256772123456')->body('Your order is on its way'));
$whatsapp->messages()->send(Text::to(Bsuid::from('UG.8f3k…'))->body('Hi'));
$whatsapp->messages()->send(Image::to($phone)->media(Media::url('https://…/rolex.jpg'))->caption('Special'));

$whatsapp->messages()->send(
    ListMessage::to($phone)->body('What would you like?')->button('Menu')
        ->section('Snacks', fn (Section $s) => $s
            ->row('rolex', 'Classic Rolex', 'UGX 4,000')
            ->row('samosa', 'Samosas', 'UGX 3,000'))
);

$whatsapp->messages()->send(
    Template::to($phone)->name('order_ready')->language('en')
        ->body(Parameter::text('A101'), Parameter::currency(25_000, 'UGX'))
);

$whatsapp->messages()->send(
    Flow::to($phone)->id('1234567890')->cta('Order now')->token($order->token)->dataExchange()
        ->body('Order from Mama’s Kitchen')
);

$group = $whatsapp->groups()->create('Ntinda riders', description: 'Daily dispatch', joinApproval: true);
$whatsapp->messages()->send(Text::to($group)->body('Three orders ready at Kololo'));

foreach ($whatsapp->templates()->list() as $template) { /* pages load lazily */ }

try {
    $whatsapp->messages()->send(Text::to($phone)->body('Hi again'));
} catch (OutsideCustomerServiceWindow) {
    $whatsapp->messages()->send(Template::to($phone)->name('reconnect'));
}

$router = Router::make()
    ->on(Filter::text('menu')->direct(), fn (TextMessage $message) => $menu->sendTo($message->from))
    ->on(Filter::matches('/^order\s+(?<number>A\d+)$/i'), fn (TextMessage $message, array $captures) => $orders->track($captures['number']))
    ->on(Filter::flow('food_order:*'), fn (FlowReply $reply) => $orders->place($reply->response))
    ->on(Filter::of(TemplateStatusUpdate::class), fn (TemplateStatusUpdate $update) => $templates->sync($update))
    ->fallback(fn (IncomingMessage $message) => $help->sendTo($message->from));

$router->dispatch(Webhook::verifyAndParse($body, $signature, $appSecret));
```

## Laravel layer: `kerustudio/laravel-whatsapp-cloud-api`

```
config/whatsapp.php               # numbers (default + named), token, app_secret, verify_token,
                                  # api_version, webhook path, queue, routes file, identity sync
routes/whatsapp.php (published)   # conversation routes, like routes/web.php
src/
├── WhatsAppServiceProvider.php
├── Facades/WhatsApp.php          # WhatsApp::fake(), assertSent()
├── WhatsAppManager.php           # WhatsApp::number('support'); per-tenant resolvers
├── Contracts/NumberResolver.php
├── Concerns/HasWhatsAppIdentity.php   # model trait + migration stub: phone, user_id,
│                                      # parent_user_id, username; findByWhatsApp(User)
├── Listeners/SyncWhatsAppIdentity.php # opt-in: follows UserChangedNumber / UserChangedUserId
├── Http/
│   ├── Controllers/WebhookController.php   # GET verify challenge, POST receive
│   └── Middleware/VerifyWebhookSignature.php
├── Routing/                      # ConversationRouter: text, button, list, flow, media, onGroup,
│                                 # fallback; ->direct(), ->inGroup(), ->from(), ->when(), ->middleware()
├── Conversations/                # ask → expect → then, cache-backed, keyed by user_id
├── Events/                       # one per update type, queueable
├── Notifications/                # WhatsAppChannel, WhatsAppMessage
├── Jobs/SendMessage.php          # queued sends, backs off on throughput errors
├── Console/                      # whatsapp:install, whatsapp:send, whatsapp:webhook:subscribe,
│                                 # whatsapp:templates:sync, whatsapp:flows:publish, whatsapp:username
└── Testing/InteractsWithWhatsApp.php   # $this->receiveWhatsApp(WebhookPayload::text('menu'))
```

```php
WhatsApp::to('256772123456')->text('Your order is on its way');
WhatsApp::to($customer)->text('Your order is ready');            // model with HasWhatsAppIdentity
WhatsApp::number('support')->to($customer)->template('order_ready', ['A101', Money::ugx(25_000)]);
WhatsApp::to($customer)->flow('food_order')->cta('Order now')->token($order->token)->send();
WhatsApp::to($group)->pin($messageId, days: 1);

// routes/whatsapp.php
WhatsApp::text('menu', ShowMenu::class)->direct();
WhatsApp::text('/^order\s+(?<number>A\d+)$/i', TrackOrder::class);
WhatsApp::text('/^done (?<order>A\d+)$/i', MarkDelivered::class)->inGroup(config('kitchen.riders_group'));
WhatsApp::button('confirm_*', ConfirmBooking::class);
WhatsApp::flow('food_order', PlaceOrder::class);
WhatsApp::onGroup(ParticipantsJoined::class, WelcomeRider::class);
WhatsApp::fallback(SendHelp::class);

final class TrackOrder
{
    public function __invoke(TextMessage $message, string $number, Orders $orders): Reply
    {
        $order = $orders->findFor($number, $message->sender);

        return Reply::text("Order {$order->number} is {$order->status->label()}.")
            ->buttons(['call_rider' => 'Call rider', 'cancel' => 'Cancel order']);
    }
}

WhatsApp::fake();
$this->receiveWhatsApp(WebhookPayload::text('order A101')->from(Bsuid::from('UG.8f3k…')));
WhatsApp::assertSent(fn (Text $message) => str_contains($message->body, 'A101'));
```

## Rust

Same split. The core mirrors the PHP modules, with a `Transport` trait for fakes, a
`#[non_exhaustive]` `Update` enum, and group-only messages enforced by trait bounds, so sending
buttons to a group doesn't compile. The Laravel for Rust integration adds a service provider,
a config `Section`, `Inject`-able clients, a `routes/whatsapp.rs` conversation router, events,
commands and testing helpers.

```rust
whatsapp.send(Text::to("256772123456").body("Your order is on its way")).await?;

pub fn routes(whatsapp: &mut WhatsAppRouter) {
    whatsapp.text("menu", handlers::show_menu).direct();
    whatsapp.text(regex!(r"^order\s+(?<number>A\d+)$"), handlers::track_order);
    whatsapp.flow("food_order", handlers::place_order);
    whatsapp.fallback(handlers::help);
}
```

## Milestones for the PHP core

1. Done: scaffold, transport, factory and client; errors mapped to exceptions.
2. Done: identity (`User`, `Bsuid`, `Group`, `Recipient`) and the
   messages resource with text, media, reaction, location, contacts and mark-as-read.
3. Done: interactive messages (reply buttons, list, CTA URL, media carousel, location request,
   flow, contact info request), templates (named and positional values, media and location
   headers, quick reply, URL, copy code, one-time password and flow buttons, limited-time
   offers, carousels, tap targets), and the media resource (upload, lookup, delete, downloads
   checked against Meta's SHA-256 and sent only to Meta's hosts).
4. Done: webhooks (verification challenge, `X-Hub-Signature-256` check, typed incoming
   messages for every documented type, statuses with pricing, conversation and group
   recipients, errors; other fields kept raw; lenient parsing tested on Meta's samples) and
   `Testing\ClientFake` with assertions and in-memory media.
5. Done: groups (create, list, retrieve, update, picture, delete, invite links, participant
   removal, join requests, pinning, the `group_id` template parameter, and typed webhooks
   for all four group fields), blocking with partial failures returned rather than thrown,
   business username with Meta's format rules checked locally and its webhook, the contact
   book, cursor pagination (`Page`), and fakes for each.
6. Done: template management (list, retrieve, create, edit, delete by name, ID or in bulk)
   with typed definitions checked against Meta's rules; resumable uploads for the handles
   template media headers and profile pictures take; Flows (create, clone, Flow JSON upload,
   preview links, assets, publish, deprecate, delete, migrate, health per phone number);
   phone numbers (list, details, health, verification, registration, PIN, conversational
   components) and the business profile; typed webhooks for template status, quality,
   category and components, phone number quality and display names, and flow status and
   endpoint alerts, read through `Notification::values()`; fakes for each resource.
   Resources on the WhatsApp Business Account need `Factory::withBusinessAccountId()`, uploads
   need `Factory::withAppId()`.
7. Routing and filters; Flow JSON builder. **Done.** `Notification::updates()` lists every
   message, status, group event and account event in order as an `Update`; `Router` sends
   each to the first matching route (fallback for unmatched messages); `Filter` matches
   text, patterns with named captures, buttons, list picks, flows by token, media,
   reactions, statuses and update classes, narrowed by chat and sender and combined freely.
   `FlowDefinition` builds Flow JSON 6.0–7.3 (7.3 by default) from `Screen`s and components
   named after their Meta `type` (`IfComponent` and `SwitchComponent` for the PHP keywords),
   with `Expression` for `${data…}`/`${form…}` references and backtick concatenation, screen
   data typed from examples, and `Action`s each component accepts. It checks Meta's
   documented limits: lengths, option counts, per-screen counts (one `If`/`Switch` branch
   at a time), terminal footers, unique screen IDs and input names, navigation targets,
   10 branches, endpoint routing and features newer than the version. It plugs into
   `Flows::create()` and `updateJson()`. `RawComponent` covers NavigationList,
   ChipsSelector, CalendarPicker, ImageCarousel and the media pickers until modelled.
8. Commerce and regional features: catalog and product messages, product templates, payments
   (`order_details`, `order_status`), address messages, call permission requests. **Done.**
   `Catalog`, `Product`, `ProductList` and `ProductCarousel` messages; catalog, single-
   and multi-product templates and media and product card carousel templates, defined
   (`Header::product()`, `Button::catalog()`/`multiProduct()`/`singleProduct()`, `Card`,
   `Carousel`) and sent (`Parameter::product()`, `TemplateButton::catalog()`/`multiProduct()`,
   `TemplateCard::product()`); `commerceSettings()` for the cart and catalog storefront;
   `Filter::order()`. `AddressMessage` with `DeliveryAddress` (prefill, saved addresses,
   validation errors) and its `AddressReply` webhook; `CallPermissionRequest` messages and
   template component, `CallPermissionReply` webhooks, and `callPermissions()->retrieve()`
   for the permission and the limits on asking and calling.
   Payments: `OrderDetailsMessage` built from a reusable `Payments\OrderDetails` (India or
   Brazil, an `Order` of `OrderItem`s with computed totals, and a `PaymentMethod`: payment
   gateway, UPI intent link or configuration, payment link, Pix, boleto or one-click card) and
   `OrderStatusMessage` with `OrderStatus::canBecome()`.
   `payments()` looks up and refunds gateway payments in India; payment statuses arrive
   as `PaymentUpdate`s (`Notification::payments()`, `Filter::payment()`), kept apart from
   message statuses, and Brazil's one-click confirmations as `PaymentMethodReply`.
   Payment templates: `Button::orderDetails()` (order details and checkout templates, which
   get `display_format: ORDER_DETAILS`) sent with `TemplateButton::orderDetails()` and
   `OrderDetails::shipping()`; Brazil's `Button::paymentRequest()` with fixed labels, sent
   with `TemplateButton::paymentRequest()` and a `PaymentRequest`; `PixFlow::AppSwitch`.
   `paymentConfigurations()` lists, creates (gateway, with its OAuth link, or UPI handle),
   links data endpoints to and removes India's payment configurations, with
   `PaymentConfigurationUpdate` webhooks.
9. Calling. **Done.** Call settings (call hours with holidays, the call button, SIP with key
   exchange), starting, pre-accepting, accepting, rejecting and ending calls with SDP
   offers and answers, recording and transcription, call links, the `calls` webhook,
   voicemail announcements, template call buttons and the calling exceptions.
10. The remaining webhook fields. **Done.** Every field Meta documents is parsed into a typed
    update, except `account_settings_update` (see the known gaps).
11. Analytics. **Done.** Messaging, pricing and call analytics, per-template and template
    group analytics. Conversation analytics and the Flows Metrics API are retired by Meta.
12. Template extras. **Done.** The template library, template groups, comparison,
    archiving and migration between accounts.
13. Marketing Messages. **Done.** Sends through the Marketing Messages API, onboarding,
    creative optimizations per template or account, and max prices.
14. Phone number and account extras. **Done.** Display names, the Official Business
    Account, compliance information, the business account, payload encryption settings,
    welcome sequences, QR codes and activities.
15. The partner client. **Done.** Embedded Signup, customer business accounts and their
    users, phone numbers, pre-verified numbers, multi-partner solutions, migrations, lines
    of credit, Marketing Messages Lite onboarding and message history.

## Known gaps

- Interactive `product` replies, sent when a user sends a product from a business's catalog,
  are documented in the interactive webhook reference but not modelled, so they arrive as
  `UnknownMessage`.
- The `account_settings_update` webhook field, which reports changes to a phone number's
  calling settings, is documented in the call settings guide but not parsed.
- `request_welcome` messages aren't in Meta's reference, so they arrive as `UnknownMessage`.

## Still to confirm against live traffic

- Adding group participants: the API reference lists `POST /{group_id}/participants`, but
  the guide says participants can only join by invite link. Not offered.
- Pin `expiration_days`: typed as an integer, shown as a string in the example. Sent as an
  integer.
- Group webhook samples are not valid JSON (comments, trailing commas) and place
  `initiated_by` both inside and outside the event. Read from the event object.
- Group list `created_at` is documented only as a string. Read as a Unix timestamp, the
  format of `creation_timestamp`.
- Group creation answers with `request_id` (from the OpenAPI spec; the guide shows no
  response). The group ID comes by webhook.
- Business username domain endings: Meta lists examples (.com, .org…), so only those are
  refused locally.
- Blocking partial failures (139100): the HTTP status isn't documented; the result is read
  from the body whatever the status.
- Sending to a BSUID: the business-scoped user ID page still says sending starts in July
  2026, but its November 5, 2026 changelog documents the responses to such sends, so
  sending is treated as live.
- Reactions, location and Flows in groups: not listed as supported, so treated as unsupported.
- Stickers in groups: Meta defines media as audio, document, image and video, so stickers are
  refused for groups.
- Flow `flow_action_payload.data`: the spec and one docs table say object, one docs example
  sends a JSON string. Sent as an object.
- Carousel quick replies: the docs set no maximum per card, only the same count on every card.
- CTA URL and carousel headers: the docs document media by URL only, so media IDs are refused.
- Template button `index`: the spec says string, some docs examples use numbers. Sent as a
  string.
- Positional body examples: the management guide and real responses nest them
  (`body_text: [[...]]`), the components page shows a flat list. Sent nested.
- URL button variables: every example uses `{{1}}`, and named URL variables are not
  documented, so only `{{1}}` is accepted, also in templates with named variables.
- One-time password buttons are created as `OTP` but read back as `URL`; `TemplateInfo` keeps
  components as Meta returns them.
- Template edits: the time-to-live range depends on the category, which an edit may not
  name, so edits accept 30 seconds to 30 days (or -1) and leave the rest to Meta.
- Resumable upload resume: the guide's resume example sends the whole file with the new
  `file_offset`. Read as "send from the offset", so only the remaining bytes are sent.
- Resumable upload authorisation: the guide requires `Authorization: OAuth <token>` on the
  `upload:` endpoints, so those two calls use it; session creation keeps `Bearer`.
- Flow migration `source_flow_names`: documented as an array in the query string. Sent as a
  JSON list, the form Meta uses for `hsm_ids`.
- Flow previews: asking for the `preview` field creates a link, so details leave it out and
  `preview()` asks for it.
- Phone number quality: one reference lists `NA`, another `UNKNOWN`; code verification
  status is `UNVERIFIED` in one, `NOT_VERIFIED` and `EXPIRED` in another. Values are kept as
  sent; the enums cover the reference used for the list endpoint.
- `verify_code`: the guide sends `code` as form data, the reference as a body field. Sent
  as JSON, like every other Graph POST here.
- Ice breakers and commands: emojis are not supported, but no rule says what counts as one,
  so they are left to Meta to refuse.
- Template webhooks send `message_template_id` as a number, unlike every other ID. Read
  as a string either way.
- `phone_number_quality_update`: `current_limit` and `old_limit` are being removed in favour
  of `max_daily_conversations_per_business`, which Meta's sample doesn't include yet. All
  three are read.
- Phone number and account doc readings: the display name guide passes `new_display_name`
  as a query parameter, as sent here, though the reference lists it as a field. The
  Official Business Account status is read from the phone number's
  `official_business_account` field, as the guide's sample does. The guide shows
  `NOT_STARTED`, which the reference's status list lacks, so statuses stay strings with an
  enum reader. The business account's `currency` and `status` come from the guide's sample.
  The reference doesn't list them. The verification status is `verified` in the guide and
  `VERIFIED` in the reference, so it is read in either case. The compliance reference writes
  "Other" and "Partnership" in its rules but upper case in its enum. Entity types are sent
  upper case and read in either case. Email addresses "under 128 characters" are held to
  127. Activities document no date filter, so none is offered.
- Payload encryption doc readings: Meta's guide page isn't served as Markdown, and the spec
  doesn't say which key encrypts a request or which JWE header fields are needed. So
  `sendEncrypted()` takes and returns the JWE as a string, and building it is left to a
  JOSE library, rather than guessing and adding a dependency. Settings follow the spec's
  `payload_encryption` object.
- Welcome sequence doc readings: the samples send `welcome_message_sequence` as a JSON
  string in form data, so it is sent JSON-encoded. Reads accept a string or an object. The
  list samples show a bare JSON array, which Graph edges don't otherwise return, so the
  transporter reads a bare list of objects as `data`. Meta calls quick replies "ice
  breakers" in the payload and FAQs in the guide. No limit on their number is documented.
- Partner doc readings: the migration intent reference describes a `{waba}/migration_intent`
  edge with a destination account and reason that no guide uses. Every guide posts
  `solution_id` or `app_id` to `set_solution_migration_intent`, which is what is sent. The
  two migration status lists differ, and the detail reference's is the enum. Statuses stay
  strings. The solution access token reference returns it flat, and the migration guide in
  a `data` list, so both are read. Assigned users' `tasks` go as a JSON query parameter, as
  the guide's sample does, and are requested on reads though the reference doesn't list the
  field. The guide's tasks `VIEW_INSIGHTS`, `MANAGE_USERS` and `MANAGE_BILLING` are in the
  enum, though the reference lacks them. Pre-verified numbers take SMS or voice codes, as the
  guide says. The reference adds IVR, which isn't offered. Only `MESSAGING` is configurable on
  solutions, so other tasks are refused before sending. Message history is documented only in
  the spec and the events reference. History entries carry `timestamp` and the events edge
  `occurrence_timestamp`, so both are read. Graph's `debug_token` reference doesn't say what an
  `expires_at` of 0 means. It can't be a real expiry, so it is read as null.
- Flow JSON doc readings: `TextCaption` is limited to 409 characters as written (maybe a
  typo for 4096); `RadioButtonsGroup` and `Dropdown` `init-value` is a string (the form
  table) though one component table says array; `min-chars`, `max-chars` and `max-length`
  are sent as numbers though typed string; input names are kept unique across `If` and
  `Switch` branches, as the duplicate-name error reads; payloads are always sent, `{}` when
  empty; option `color` and the 6.0+ option properties are not modelled yet.
- Commerce doc readings: catalog, MPM and SPM buttons are sent with the fixed labels Meta's
  syntax shows ("View catalog", "View items", "View"); the 10-section limit is documented
  for multi-product templates only, so product list messages are held to 30 products and
  titled sections alone; MPM and carousel templates are held to the marketing category,
  which their docs state, while catalog and SPM templates are not; the catalog template
  button's `sub_type` is sent as `CATALOG`, as written.
- Address and calling doc readings: address messages default to country `IN`, the only one
  Meta supports, and take a text header and footer as the "four parts" sentence allows;
  the pin code limit (6) is the only field limit Meta states. The call permission guide's
  template sample has a header without `format` and with `body_text`; the template guides'
  samples (body plus `call_permission_request`) are followed instead.
- Payment doc readings: `OrderDetails` works out the subtotal (sale price when set, times
  quantity) and the total (plus tax and shipping, less discount) rather than taking them,
  since Meta rejects any other figures; tax defaults to zero, which Brazil documents as
  hiding the tax line. India's transition table spells `partially-shipped`, but its
  parameter table and Brazil's use `partially_shipped`, which is sent. `canBecome()` allows
  resending the current status, which Meta neither allows nor forbids. Order expiry must be
  at least 300 seconds ahead; that is left to Meta because it depends on the clock at send
  time. India's beneficiaries are "required for shipped physical goods", which a builder
  can't tell, so they are not enforced. The item field is sent as `importer_address`, as
  in every sample, not `importer_adress` from one table, and as the object every sample
  shows (address lines, city, zone code, postal code, country code), though the tables
  call it a string. Without a catalog, India's items need their country of origin, importer name
  and importer address: the gateway and dynamic VPA pages say required, the UPI intent page
  says optional, and the stricter reading is enforced.
- Payment lookup doc readings: the webhook sample puts `refunds` on the payment while the
  lookup puts them on each transaction, so both are read (`allRefunds()`). The refund
  request's amount fields are sent as strings, as its table and sample show.
- Payment template doc readings: `display_format: ORDER_DETAILS` (the reference's only
  enum value) is written for every template with an order details button, as Brazil's
  sample does for both categories; India's utility sample leaves it out and mentions it
  only for marketing, so its effect on Indian utility templates is still to confirm. A
  template holds one order details button, as every sample does, and at most 3 buttons
  with a payment request button. Checkout buttons on carousel cards are not built: the
  media card carousel doc they point to isn't in the reference. An order's expiry keeps
  its description, which checkout samples leave out but the order details docs require.
- Payment configuration doc readings: statuses are `Needs_Testing` in the tables but
  `Needs Testing` in the webhook sample, and provider names `razorpay` in the tables but
  `RazorPay` in a sample, so `PaymentConfiguration::is()` matches statuses either way and
  provider names are kept as sent. The data endpoint field is sent as `data_endpoint_url`,
  as in the sample, not `data-endpoint-url` from the table.
- Flow lifecycle readings: published flows can be edited (metadata or Flow JSON), which
  returns them to draft, as the lifecycle guide and the changelog say; the older "once
  published, flows can no longer be updated" line elsewhere is outdated. Only deprecated
  flows are refused by the fake; whether throttled or blocked flows can be edited isn't
  documented, so that is left to Meta. Older flows that don't support editing are rejected
  by Meta, not checked here.
- `Reaction::remove()` sends `"emoji": ""`, which the API has accepted for removing a
  business's reaction; Meta's current reaction pages describe only users removing theirs
  (a webhook without `emoji`, read as `ReactionMessage::isRemoval()`).
- Webhook dedupe keys assume Meta resends an update with the same content, as its retry docs
  describe. Message keys add the message type to Meta's ID, because Meta's edit, revoke and
  unsupported-edit samples share one ID; whether two edits of one message ever share an ID
  isn't documented. Account events are keyed with the entry `time`, so the same event sent
  again on another day gets a new key, and two identical events without a `time` share one.
- Calling doc readings: in the commented webhook samples the user is on `to` for
  business-initiated calls and on `from` for user-initiated ones, which the field tables
  confirm with `to_user_id` and `from_user_id`. Two uncommented samples put the business's
  own number on the other side, so they're not followed. Recording and transcription
  events have no `direction`, so the user is read from whichever side carries a user ID.
  Terminate statuses are `COMPLETED` and `FAILED` in the tables but `Completed` and
  `Failed` in a sample, so call statuses are read in any case.
- Call settings readings: `weekly_operating_hours` is marked required, with nothing said
  for call hours that are turned off, so `CallHours::always()` sends only the status and
  time zone. Leaving out `holiday_schedule` clears it, so an empty one is left out too.
  Holidays use `start_time` and `end_time` rather than the week's `open_time` and
  `close_time`, and their docs don't say whether a holiday means open or closed for those
  hours, so `holiday()` only passes the hours on. The settings sample sends
  `announcement_media_id` as a number; it is sent as a string, like every other media ID.
  Low pickup rate warnings and enforcement arrive as `account_update` violations and as
  restrictions in the call settings, which are both read.
- The template call button send sample leaves out `index`, which every other template
  button has, so `TemplateButton::voiceCall()` sends it, defaulting to 0.
- Account webhook readings: `business_capability_update` documents
  `max_daily_conversations_per_business` as a `TIER_*` string, but its sample sends the
  number `2000`, so the limit is read as a string either way. `account_update` sends
  `waba_info` with different keys per event (ad account, partner app, solution), so one
  `SharedAccount` holds them all, each null when absent. Certification rejection reasons
  include `NONE` on approved submissions, which is left out. Raw event and status names are
  kept as sent, with enums only where Meta's list is closed and other code needs it.
- WhatsApp Business app readings: the history sample for a business that declined to share
  is a bare value rather than a webhook, so its fixture wraps it. History media follow-ups
  arrive in the `history` field as `messages` (sent by the user) or `message_echoes` (sent
  by the business), rather than in their own fields, so they are read there and never
  reach `messages()`. That they reuse the placeholder's message ID is read from the sample;
  the prose doesn't say. Thread messages from the business carry no `from_user_id` and come
  from the business's own number, which is how they are told apart. `smb_app_state_sync`
  documents only the `contact` type, so other kinds are skipped.
- Analytics readings: `conversation_analytics` stopped on November 1, 2026 and the Flows
  Metrics API on April 30, 2026, so neither is offered. Messaging analytics spell
  granularity `DAY` and `MONTH`, while pricing and call analytics spell it `DAILY` and
  `MONTHLY`, so one `Granularity` sends each its own. Call analytics document lowercase
  dimensions (`phone`, `direction`, `country`) and uppercase directions and metrics, and
  are sent as documented. Template analytics samples send metric types comma-separated and
  IDs as a JSON array, while group analytics send both as arrays, so each is sent as its
  sample shows. Template conversion metrics have no documented response shape, so any
  other number on a template data point is kept under its own name. Lookback limits need
  the current time and are left to Meta.
- Template readings: the Template Library page's sample request calls
  `/<WABA_ID>/message_templates?search=` and its sample response is one bare template, but
  the endpoint it documents is `GET /message_template_library`, which the groups docs also
  call, so that is used, and its results are read as a `data` list. Library button inputs
  are shown as a single-quoted string, while the API reference types them as an array of
  objects, which is what is sent. Comparison documents `start` and `end` as Unix timestamps,
  but its sample sends milliseconds, so seconds are sent. Template groups have no documented
  list endpoint, so none is offered. Click tracking is turned off with the template's current
  category, as the analytics page requires.
- Marketing Messages readings: creative optimizations are set per template
  (`degrees_of_freedom_spec` on create and edit) or per account, never per message, so they
  live on `TemplateDefinition`, `TemplateUpdate` and `updateCreativeFeatures()` rather than on
  `send()`. Meta reads them back in two shapes: templates list `{key, value: {enroll_status}}`
  with uppercase keys, while accounts nest one lowercase map in `data[].creative_features_spec[]`.
  Both are read. Max prices are written with `optimization_spec`, which replaced `bid_spec` on
  templates (accepted until July 31, 2026). The per-message multiplier is still documented
  under `bid_spec.per_message_bid_multiplier`, so that is sent. Its placeholder is quoted but
  typed Float, so a number is sent. Country multipliers are written as a map but read as a key
  and value list. An empty map removes them, so it is sent as `{}`. Only `ELIGIBLE` and
  `ONBOARDED` onboarding statuses are documented, so the status stays a string, and the
  deprecated `marketing_messages_lite_api_status` is not used. The paused features stay as
  enum cases, since the spec still accepts them. Template optimizations are read with
  `templates()->optimization()` and kept out of the default template fields.

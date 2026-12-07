# Testing with fakes

`ClientFake` stands in for the real client in your tests. Nothing leaves the process:
messages are recorded, and every resource keeps what you create in memory and answers the
way Meta does, including Meta's errors.

- [Setting up](#setting-up)
- [Asserting messages](#asserting-messages)
- [Simulating errors](#simulating-errors)
- [Resource fakes](#resource-fakes)
- [Testing webhook handlers](#testing-webhook-handlers)

## Setting up

Type-hint `ClientContract` wherever your code takes the client, so a test can pass the fake:

```php
use KeruStudio\WhatsAppCloudApi\Contracts\ClientContract;
use KeruStudio\WhatsAppCloudApi\Messages\Template;

final readonly class OrderNotifier
{
    public function __construct(private ClientContract $whatsapp) {}

    public function shipped(string $phone, string $orderNumber): void
    {
        $this->whatsapp->messages()->send(
            Template::to($phone)->name('order_shipped', 'en_US')->body(['order_number' => $orderNumber]),
        );
    }
}
```

The assertions are PHPUnit assertions, so they count in PHPUnit and Pest alike; install
`phpunit/phpunit` (or Pest) as a dev dependency.

## Asserting messages

```php
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;

$whatsapp = new ClientFake;

(new OrderNotifier($whatsapp))->shipped('+16505551234', 'A1042');

$whatsapp->assertSent(Template::class);
$whatsapp->assertSent(Template::class, fn (Template $template) => $template->getName() === 'order_shipped');
$whatsapp->assertSentTo('+16505551234');
$whatsapp->assertSentTimes(Template::class, 1);
```

| Assertion | Passes when |
| --- | --- |
| `assertSent($class, $callback)` | A message of the class was sent, and the callback accepts it. |
| `assertNotSent($class, $callback)` | No such message was sent. |
| `assertSentTimes($class, $times)` | Exactly that many messages of the class were sent. |
| `assertNothingSent()` | No message was sent at all. |
| `assertSentTo($recipient, $class)` | A message went to the recipient: a phone number in any format, a BSUID, a `User` or a `Group`. |
| `assertMarkedAsRead($messageId, $withTyping)` | The message was marked as read, with or without the typing indicator. |
| `assertBlocked($user)`, `assertNotBlocked($user)` | The user is, or isn't, blocked. |
| `assertUploaded($callback)` | Media was uploaded, and the callback accepts the `MediaFile`. |

`sent()` returns the messages themselves, optionally only those of a class, to inspect
them with your own assertions. Builders have getters for the main values, such as
`Text::getBody()`, `Template::getName()` and `getCaption()` on media, and `toArray()` gives
the request body Meta would receive.

Messages are still built when they are sent to the fake, so a message Meta would refuse,
such as an interactive message to a group, fails in your test as it would in production.

## Simulating errors

Make the next send throw any exception, such as the one Meta answers with outside the
customer service window:

```php
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;

$whatsapp = (new ClientFake)->failNextWith(GraphException::from([
    'code' => 131047,
    'message' => 'Re-engagement message',
    'error_data' => ['details' => 'Message failed to send because more than 24 hours have passed.'],
], 400));
```

`GraphException::from()` picks the same class the real client would for Meta's error code,
here `OutsideCustomerServiceWindow`; see [Errors](errors.md).

## Resource fakes

Every resource has a fake with the same methods as the real one. They follow Meta's rules:
templates start pending, flows start as drafts and can't be deleted once published, an
unknown ID throws the error Meta gives, and so on. Each adds helpers for the parts Meta
would do for you:

| Fake | Helpers |
| --- | --- |
| `media()` | `add($mediaId, $contents, $mimeType)` (or `ClientFake::withMedia()`), `uploads()`, `deleted()` |
| `templates()` | `setStatus($templateId, TemplateStatus::Approved)`, as review would. `addLibraryTemplate($id, $name, $fields)`, `setComparison($templateId, $otherTemplateId, $comparison)`, `migrations()`. Archiving follows Meta's rules and restores the earlier status. |
| `templateGroups()` | Groups of the fake's templates, with Meta's unique names and one group per template |
| `flows()` | `setStatus($flowId, FlowStatus::Blocked)`, as endpoint monitoring would |
| `groups()` | `addParticipant($group, $user)` and `addJoinRequest($group, $user)`, as if people used the invite link. Created groups exist at once, as `fake-group-1`, `fake-group-2`… |
| `blockedUsers()` | `isBlocked($user)` |
| `contactBook()` | `add($bsuid)` |
| `callPermissions()` | `grant($user, CallPermissionStatus::Temporary, $expiresAt)` |
| `calls()` | `failWith($exception)`, `actions()`, `assertCalled($user)`, `assertNotCalled($user)`, `assertPreAccepted($callId)`, `assertAccepted($callId)`, `assertRejected($callId)`, `assertTerminated($callId)`, `assertNothingCalled()`. Placed calls get IDs `wacid.fake-1`, `wacid.fake-2`… |
| `callSettings()` | `assertUpdated()`. Each update keeps what it doesn't set, as Meta does. |
| `payments()` | `setPayment($configuration, $payment)`, `refunds()` |
| `paymentConfigurations()` | `activate($name)`, `dataEndpoint($name)` |
| `phoneNumber()` | `unverified()`, `expectCode($code)`, `assertCodeRequested($method)`, `assertRegistered()`, `approveDisplayName()`. An approved name applies at the next registration, as Meta's does. |
| `phoneNumbers()` | `add($id, $displayPhoneNumber, $verifiedName)` |
| `uploads()` | `assertUploaded()` |
| `analytics()` | `add(...$dataPoints)`, `templateAnalyticsConfirmed()` |
| `marketingMessages()` | `sent()`, `setOnboardingStatus($status)`, `setReachEstimate($estimate)`. Accounts start onboarded. |
| `messages()` | `sentEncrypted()`, the JWEs given to `sendEncrypted()` |
| `qrCodes()` | Codes `FAKEQR00000001`, `FAKEQR00000002`…, refused past 2,000 |
| `officialBusinessAccount()` | `setStatus(OfficialBusinessStatus::Approved)`, as review would, and `applications()`. Requests start at `NOT_STARTED` and a pending or approved number can't apply again. |
| `complianceInfo()` | Starts with none |
| `businessAccount()` | `withActivities(...$activities)`. `subscriptions()` has `assertSubscribed($callbackUrl)` and starts subscribed. Scheduled campaigns stay scheduled. |
| `welcomeSequences()` | `useInAd($sequenceId)`, after which changes and deletion fail with error 4027012 |

### Partner client fakes

`Testing\Partners\PartnerClientFake` stands in for the partner client. Its app ID is
`530117429394781` and its business portfolio `506914307656634`, unless the constructor
says otherwise.

| Fake | Helpers |
| --- | --- |
| `signup()` | `withCode($code, $token, $businessAccountIds)`. Each code exchanges once, and any other code fails as an expired one. `debugToken()` grants a token's accounts. |
| `businessAccounts()` | `addOwned($id, $name)`, `addClient($id, $name)`, `addSystemUser($wabaId, $id, $name)`. Users can be assigned only to accounts the fake knows. |
| `phoneNumbers($wabaId)` | New numbers start unverified and pending, and the same number can't be added twice. |
| `preverifiedNumbers()` | Codes are `123456`. A verification lasts 90 days and can be renewed only within 45 days of expiring. `expire($id)` ends one early. |
| `solutions()` | `receive($name, $ownerAppId)` adds a solution sent to the app, and `onboard($solutionId, $wabaId)` links an account. States follow Meta's: a sent solution is accepted or rejected once, and deactivation waits for an answer. |
| `migrations()` | `setStatus($intentId, MigrationStatus::Completed)`, as the customer's approval would |
| `creditLines()` | `addCreditLine($id, $legalEntityName)`. Revoked sharing stays, as `DELETED`. |
| `clientBusinesses()` | `connect($id, $name)`, `onboardingRequests()` |
| `messageHistory($phoneNumberId)` | `record($wamid, DeliveryStatus::Sent, DeliveryStatus::Delivered…)` |

```php
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Body;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;

$whatsapp = new ClientFake;

$created = $whatsapp->templates()->create(
    TemplateDefinition::utility('order_shipped', 'en_US')->body(Body::text('Order {{1}} has shipped.', ['A1042'])),
);

$whatsapp->templates()->setStatus($created->id, TemplateStatus::Approved);

// Code under test that lists approved templates now finds it.
```

## Testing webhook handlers

Handlers take the objects `Webhook::parse()` returns, so a test can feed them a payload
as Meta sends it. Meta's documentation has a sample for every webhook; save the ones you
handle as fixtures.

```php
use KeruStudio\WhatsAppCloudApi\Messages\Text;
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Routing\Router;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\TextMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Webhook;

$whatsapp = new ClientFake;

$router = Router::make()->on(Filter::text('menu'), fn (TextMessage $message) => $whatsapp->messages()->send(
    Text::to($message->chat())->body('Here is our menu: https://example.com/menu'),
));

$router->dispatch(Webhook::parse((string) file_get_contents(__DIR__.'/fixtures/menu-request.json')));

$whatsapp->assertSent(Text::class, fn (Text $reply) => str_contains($reply->getBody(), 'menu'));
```

To test the signature check too, sign the fixture with a test app secret, as Meta does:

```php
$payload = (string) file_get_contents(__DIR__.'/fixtures/menu-request.json');
$signature = 'sha256='.hash_hmac('sha256', $payload, 'test-app-secret');

$notification = Webhook::verifyAndParse($payload, $signature, 'test-app-secret');
```

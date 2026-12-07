# Tech Providers and Solution Partners

The partner client works for your app and business portfolio, not for one phone number. It
onboards customers through Embedded Signup and manages their business accounts, phone
numbers, multi-partner solutions and lines of credit.

- [Creating a partner client](#creating-a-partner-client)
- [Embedded Signup](#embedded-signup)
- [Customer business accounts](#customer-business-accounts)
- [Phone numbers](#phone-numbers)
- [Pre-verified phone numbers](#pre-verified-phone-numbers)
- [Multi-partner solutions](#multi-partner-solutions)
- [Migrating accounts between solutions](#migrating-accounts-between-solutions)
- [Lines of credit](#lines-of-credit)
- [Marketing Messages Lite onboarding](#marketing-messages-lite-onboarding)
- [Message history](#message-history)
- [Testing](#testing)

## Creating a partner client

```php
use KeruStudio\WhatsAppCloudApi\WhatsApp;

$partner = WhatsApp::partner(
    accessToken: $systemUserToken,
    appId: $appId,
    businessId: $businessPortfolioId,
    appSecret: $appSecret,
);
```

Or with the factory, which takes the same settings as the phone number client:

```php
$partner = WhatsApp::factory()
    ->withAccessToken($systemUserToken)
    ->withAppId($appId)
    ->withAppSecret($appSecret)
    ->withBusinessId($businessPortfolioId)
    ->makePartner();
```

| Setting | Needed for |
| --- | --- |
| App ID | Embedded Signup, solutions, migrations, connected client businesses |
| App secret | Exchanging Embedded Signup codes |
| Business portfolio ID | Business account lists, pre-verified numbers, lines of credit |

Calling a resource without the setting it needs throws `InvalidConfiguration`, naming the
setting to add.

To work with one customer's number once they are onboarded, make a normal client with
their business token:

```php
$whatsapp = WhatsApp::client($customerToken, $phoneNumberId, $businessAccountId);
```

## Embedded Signup

Embedded Signup runs in the customer's browser. When it finishes, your page gets a code
and a session message naming the customer's phone number, business account and business
portfolio. Send both to your server.

The code lasts 5 minutes. Exchange it for the customer's business token:

```php
$token = $partner->signup()->exchangeCode($code);
```

Read the session message as the page received it, decoded or as JSON:

```php
use KeruStudio\WhatsAppCloudApi\Partners\Signup\SignupEvent;
use KeruStudio\WhatsAppCloudApi\Partners\Signup\SignupEventType;

$event = SignupEvent::from($request->getContent());

if ($event?->isFinished()) {
    $event->phoneNumberId;
    $event->businessAccountId;
    $event->businessId;
}

$event?->type === SignupEventType::Cancel;  // $event->currentStep says where they left
$event?->type === SignupEventType::Error;   // $event->errorMessage, $event->sessionId
```

`SignupEvent::from()` returns null for any other message.

Without the session message, the token itself names the business accounts it was granted,
newest first:

```php
$details = $partner->signup()->debugToken($token);

$details->valid;
$details->businessAccountIds();  // ['102290129340398']
$details->expiresAt;             // null when Meta gives no expiry
```

## Customer business accounts

```php
$partner->businessAccounts()->owned();    // accounts your portfolio owns
$partner->businessAccounts()->clients();  // accounts customers shared with you
```

Both return a `Page` of `BusinessAccountInfo`, with up to 100 accounts a page.

People and system users get tasks on an account:

```php
use KeruStudio\WhatsAppCloudApi\Partners\Task;

$accounts = $partner->businessAccounts();

$accounts->systemUsers($wabaId);
$accounts->assignUser($wabaId, $systemUserId, Task::Manage);
$accounts->assignedUsers($wabaId)->items[0]->tasks();  // [Task::Manage]
$accounts->removeUser($wabaId, $systemUserId);
```

Meta lists more tasks than its reference names. Tasks Meta adds later stay readable in
`taskValues`.

## Phone numbers

Add a number to a customer's business account with its country calling code and national
number:

```php
$phoneNumberId = $partner->phoneNumbers($wabaId)->add('256', '772123456', 'Kololo Kitchen');

$partner->phoneNumbers($wabaId)->list();
```

Then verify and register it through a normal client for that number:

```php
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;

$whatsapp = WhatsApp::client($customerToken, $phoneNumberId);

$whatsapp->phoneNumber()->requestCode(CodeMethod::Sms, 'en_US');
$whatsapp->phoneNumber()->verifyCode('123456');
$whatsapp->phoneNumber()->register($pin);
```

## Pre-verified phone numbers

Numbers you verify ahead of time appear in Embedded Signup for customers to claim, so they
skip the verification step.

```php
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeVerificationStatus;

$pool = $partner->preverifiedNumbers();

$id = $pool->add('+256772123456');
$pool->requestCode($id, CodeMethod::Sms, 'en_US');
$pool->verifyCode($id, '123456');

$number = $pool->retrieve($id);
$number->status();    // CodeVerificationStatus::Verified
$number->expiresAt;

$pool->list(CodeVerificationStatus::Expired);
$pool->delete($id);
```

Meta's timings:

- A number added to the pool must be verified within 30 days, or Meta removes it.
- A verification lasts 90 days. An unclaimed number then becomes `EXPIRED` and leaves
  Embedded Signup.
- A verified number can be verified again from 45 days before it expires.
- A claimed number must be registered within 90 days of its verification, not of the claim.

Numbers can be shared with partner businesses too:

```php
$pool->share($id, $partnerBusinessId);
$pool->partners($id);
$pool->unshare($id, $partnerBusinessId);
```

## Multi-partner solutions

A multi-partner solution lets a Solution Partner and a Tech Provider onboard customers
together through one Embedded Signup. The owner creates it and sends it to the partner:

```php
use KeruStudio\WhatsAppCloudApi\Partners\Task;

$solutionId = $partner->solutions()->create(
    'Kololo + CRM',
    partnerAppId: $partnerAppId,
    ownerPermissions: [Task::Messaging],
    partnerPermissions: [Task::Messaging],
);
```

Names are 2 to 75 characters. `MESSAGING` is the only permission that can be configured,
and any other is refused before sending.

The partner reads it, then accepts or rejects it. An accepted solution can't be declined
later.

```php
use KeruStudio\WhatsAppCloudApi\Partners\SolutionRole;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionStatus;

$solutions = $partner->solutions();

$solutions->list(SolutionRole::Partner);
$solution = $solutions->retrieve($solutionId);
$solution->partners[0]->permissions;

$solutions->accept($solutionId);
$solutions->retrieve($solutionId)->status();  // SolutionStatus::Active
```

Deactivating an active solution needs the other side's agreement:

```php
$solutions->requestDeactivation($solutionId);
$solutions->retrieve($solutionId)->pendingRequest();  // SolutionPendingRequest::PendingDeactivation

$solutions->acceptDeactivation($solutionId);  // or rejectDeactivation()
```

A partner gets a token for each customer business that shared an account with the
solution:

```php
$token = $solutions->accessToken($solutionId, $customerBusinessId);
$token->accessToken;
$token->expiresAt;

$solutions->forBusinessAccount($wabaId);  // the solutions an account was onboarded through
```

Solution changes arrive as `partner_solutions` webhooks, read as `PartnerSolutionUpdate`.
See [webhooks](webhooks.md).

## Migrating accounts between solutions

Moving a customer's account onto a solution, or off one to your app, starts with a
migration intent made with the customer's business token. The customer approves it in
Meta Business Suite.

```php
use KeruStudio\WhatsAppCloudApi\Partners\MigrationStatus;

$customer = WhatsApp::partner($customerToken, $appId, $businessPortfolioId);

$intentId = $customer->migrations()->toSolution($wabaId, $solutionId);
$intentId = $customer->migrations()->toApp($wabaId);

$partner->migrations()->retrieve($intentId)->status();  // MigrationStatus::Completed
```

## Lines of credit

Solution Partners pay for their customers' messages with a line of credit:

```php
use KeruStudio\WhatsAppCloudApi\Partners\InvoiceCurrency;

$credit = $partner->creditLines();

$line = $credit->list()->items[0];
$allocation = $credit->shareAndAttach($line->id, $wabaId, InvoiceCurrency::Usd);

$credit->allocations($line->id, receivingBusinessId: $customerBusinessId);
$credit->revoke($allocation->id);
$credit->allocation($allocation->id)->requestStatus;  // 'DELETED'
```

The currency is the one the customer is invoiced in: Australian dollars, euros, pounds,
rupiah, rupees or US dollars. It can't change once the line is attached. Revoking covers every business account the
customer's business shared with you.

## Marketing Messages Lite onboarding

```php
$businesses = $partner->clientBusinesses();

$businesses->list();  // businesses connected to your app
$requestId = $businesses->onboardToMarketingMessagesLite($customerBusinessId, solutionId: $solutionId);
```

The customer approves the request in Meta Business Suite.

## Message history

The message history shows each delivery status a sent message went through, and how the
webhook for it fared at each app:

```php
use KeruStudio\WhatsAppCloudApi\MessageHistory\DeliveryStatus;

$history = $partner->messageHistory($phoneNumberId);

$entry = $history->list(messageId: $wamid)->items[0];

foreach ($entry->events as $event) {
    $event->deliveryStatus();    // DeliveryStatus::Delivered
    $event->occurredAt;
    $event->webhookUrl;
    $event->webhookUpdateState;  // 'SUCCESS' or 'ERROR'
}

$history->events($entry->id, DeliveryStatus::Error);
```

## Testing

`PartnerClientFake` stands in for the partner client. Each resource keeps its state in
memory and follows Meta's rules:

```php
use KeruStudio\WhatsAppCloudApi\Testing\Partners\PartnerClientFake;

$partner = new PartnerClientFake;

$partner->signup()->withCode('code-from-signup', 'customer-token', ['102290129340398']);
$partner->businessAccounts()->addClient('102290129340398', 'Kololo Kitchen');
$partner->creditLines()->addCreditLine('1972385232742146', 'Kololo Partners');

$solutionId = $partner->solutions()->receive('Lucky Shrub + CRM', ownerAppId: '21202248997039');

// Code under test exchanges the code, accepts the solution, shares the credit line…

$partner->solutions()->retrieve($solutionId)->status();  // SolutionStatus::Active
```

See [Testing with fakes](testing.md#partner-client-fakes) for every helper.

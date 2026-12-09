# Phone numbers and business accounts

These are the settings around your business phone number and your WhatsApp Business Account:
the display name, where webhooks go, QR codes, Official Business Account status, India's
compliance information, payload encryption, and the account's own details, activity and
Click to WhatsApp welcome sequences.

- [Display name](#display-name)
- [Webhook callback URLs](#webhook-callback-urls)
- [QR codes](#qr-codes)
- [Official Business Account](#official-business-account)
- [Compliance information for India](#compliance-information-for-india)
- [Payload encryption](#payload-encryption)
- [The business account](#the-business-account)
- [Welcome message sequences](#welcome-message-sequences)
- [Testing](#testing)

The business account features need the account ID (`Factory::withBusinessAccountId()`).
Everything else works on the client's phone number.

## Display name

A new display name goes to Meta for review. Meta allows 10 changes in 30 days.

```php
$whatsapp->phoneNumber()->requestDisplayName('Lucky Shrub');

$request = $whatsapp->phoneNumber()->displayNameRequest();
$request->name;        // 'Lucky Shrub'
$request->status();    // NameStatus::PendingReview
$request->isPending(); // true
```

An approved name applies only once you register the number again, within 14 days:

```php
$whatsapp->phoneNumber()->register($pin);
```

Numbers with Official Business Account status can't change their name this way. Their
owners contact Meta's support instead.

## Webhook callback URLs

Meta sends webhooks to your app's callback URL. A phone number or a business account can
send them to another URL instead. Meta uses the number's URL first, then the account's,
then the app's. The URL needs HTTPS with a valid certificate, and at most 200 characters.

```php
$whatsapp->phoneNumber()->overrideWebhook('https://example.com/whatsapp/support-line', $verifyToken);

$whatsapp->phoneNumber()->webhookConfiguration()->effectiveUrl(); // where webhooks go now

$whatsapp->phoneNumber()->removeWebhookOverride();
```

For a whole business account, see [subscriptions](#webhook-subscriptions). Template and
account webhooks such as `message_template_status_update` and `account_update` always go to
the app's URL.

## QR codes

A QR code opens a chat with your number, with a message already typed. Each number can have
2,000 codes, and a prefilled message is at most 140 characters.

```php
use KeruStudio\WhatsAppCloudApi\QrCodes\QrImageFormat;

$qr = $whatsapp->qrCodes()->create('Hi, I want to book a table', QrImageFormat::Png);

$qr->code;        // '4O4YGZEG3RIVE1'
$qr->deepLinkUrl; // 'https://wa.me/message/4O4YGZEG3RIVE1'
$qr->imageUrl;    // the PNG to print

$whatsapp->qrCodes()->update($qr->code, 'Hi, I want to order');
$whatsapp->qrCodes()->retrieve($qr->code, QrImageFormat::Svg);
$whatsapp->qrCodes()->list(limit: 25);
$whatsapp->qrCodes()->delete($qr->code);
```

Changing the message keeps the same image and link, so printed codes keep working.
Deleting a code stops its image and link from working.

## Official Business Account

An Official Business Account has a blue checkmark beside its name. Meta grants it to
verified businesses that have been on the platform for 30 days, with two-step verification
and an approved display name.

```php
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\OfficialBusinessApplication;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\OfficialBusinessStatus;

$result = $whatsapp->officialBusinessAccount()->apply(
    OfficialBusinessApplication::make('https://www.luckyshrub.com', 'US')
        ->language('en')
        ->supportingLinks(
            'https://news.example.com/lucky-shrub',
            'https://magazine.example.com/gardens',
            'https://en.wikipedia.org/wiki/Lucky_Shrub',
            'https://www.instagram.com/luckyshrub',
            'https://www.facebook.com/luckyshrub',
        ),
);

$result->trackingId;

$whatsapp->officialBusinessAccount()->status()->status(); // OfficialBusinessStatus::Pending
```

Supporting links show the business is notable, 5 to 10 of them. After a rejection, you
can apply again after 30 days.

## Compliance information for India

Businesses messaging people in India give their legal entity, a grievance officer and
customer care contacts:

```php
use KeruStudio\WhatsAppCloudApi\Compliance\ComplianceInfo;
use KeruStudio\WhatsAppCloudApi\Compliance\CustomerCare;
use KeruStudio\WhatsAppCloudApi\Compliance\EntityType;
use KeruStudio\WhatsAppCloudApi\Compliance\GrievanceOfficer;

$whatsapp->complianceInfo()->update(ComplianceInfo::make(
    'Lucky Shrub Private Limited',
    EntityType::PrivateCompany,
    GrievanceOfficer::make('Chandravati P.', 'grievances@luckyshrub.com', mobileNumber: '+913198375084'),
    CustomerCare::make('support@luckyshrub.com', landlineNumber: '+914422987654'),
));

$whatsapp->complianceInfo()->retrieve(); // null until given
```

`EntityType::Other` takes a description as the fifth argument. Only `Other` and
`Partnership` entities can state whether they are registered, with `->registered()`.

## Local storage

Local storage keeps a number's message content at rest in one country, for businesses
with data residency rules. Meta changes it only while the number is unregistered, so turn
it on before registering, or deregister first:

```php
$whatsapp->phoneNumber()->deregister();
$whatsapp->phoneNumber()->enableLocalStorage('DE');
$whatsapp->phoneNumber()->register($pin);
```

`PhoneNumber::DATA_LOCALIZATION_REGIONS` lists the country codes Meta accepts.
`disableLocalStorage()` turns it off the same way.

## Payload encryption

Payload encryption adds JWE on top of TLS. Message requests, their responses and message
echo webhooks are then encrypted. Turn it on with the base64 public key of a 2048-bit RSA
key pair you hold:

```php
$whatsapp->phoneNumber()->enablePayloadEncryption($base64PublicKey);

$encryption = $whatsapp->phoneNumber()->payloadEncryption();
$encryption->enabled;
$encryption->cloudEncryptionKey;
```

Then send messages as JWE. The JWE's plaintext is the usual message body, such as
`$message->toArray()`, and Meta answers with the response encrypted the same way:

```php
$encryptedResponse = $whatsapp->messages()->sendEncrypted($jwe);
```

The package doesn't build or open the JWE itself. That needs a JOSE library. Meta lists
A128GCM, A256GCM, A128CBC-HS256, A192CBC-HS384 and A256CBC-HS512 for content encryption,
RSA1_5 and RSA-OAEP for keys, and uses A256GCM with RSA-OAEP for its own responses and
webhooks. Error responses come back unencrypted, as the usual exceptions.

## The business account

```php
$account = $whatsapp->businessAccount()->retrieve();

$account->name;
$account->currency;
$account->timezoneId;
$account->reviewStatus();       // ReviewStatus::Approved
$account->isBusinessVerified();

$whatsapp->businessAccount()->update(name: 'Lucky Shrub Gardens');
```

The time zone and currency can't change once a line of credit is attached.

### Webhook subscriptions

Your app gets an account's webhooks only once it is subscribed to the account:

```php
$subscriptions = $whatsapp->businessAccount()->subscriptions();

$subscriptions->subscribe();
$subscriptions->overrideWebhook('https://example.com/whatsapp/webhook', $verifyToken);
$subscriptions->list();        // the apps subscribed, with any override
$subscriptions->unsubscribe();
```

Subscribing again without an override removes the account's override.

### Activity history

```php
$activities = $whatsapp->businessAccount()->activities(limit: 50);

foreach ($activities->items as $activity) {
    $activity->eventType;  // 'MESSAGE_TEMPLATE_ADDED'
    $activity->category;   // 'MESSAGE_TEMPLATE'
    $activity->occurredAt;
}
```

Event types and categories are kept as Meta sends them, since Meta lists more than 50.

### Scheduled campaigns

```php
use KeruStudio\WhatsAppCloudApi\BusinessAccounts\ScheduledCampaign;

$scheduleId = $whatsapp->businessAccount()->scheduleCampaign(new ScheduledCampaign(
    name: 'Weekend sale',
    description: 'Saturday launch',
    templateId: $templateId,
    audienceId: $audienceId,
    phoneNumberId: $whatsapp->phoneNumberId(),
    deliveryTime: new DateTimeImmutable('saturday 09:00'),
));

$whatsapp->businessAccount()->schedules()->items[0]->status(); // CampaignScheduleStatus::Scheduled
```

## Welcome message sequences

A Click to WhatsApp ad can greet people with a sequence from your app: a text, a message
typed for them, and quick replies.

```php
use KeruStudio\WhatsAppCloudApi\WelcomeSequences\WelcomeSequence;

$sequenceId = $whatsapp->welcomeSequences()->create('Ad: weekend', WelcomeSequence::make()
    ->text('Hi! 👋')
    ->prefilledMessage('I saw your weekend offer')
    ->quickReplies('Book a table', 'See the menu'));

$whatsapp->welcomeSequences()->update($sequenceId, name: 'Ad: weekend brunch');
$whatsapp->welcomeSequences()->retrieve($sequenceId)->usedInAd;
$whatsapp->welcomeSequences()->list();
$whatsapp->welcomeSequences()->delete($sequenceId);
```

In the Marketing API, the ad names the sequence as `partner_app_welcome_message_flow_id`. A
sequence an active ad uses can't be changed or deleted (error 4027012).

## Testing

`ClientFake` has a fake for each of these. They keep state in memory and follow Meta's
rules:

```php
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\OfficialBusinessStatus;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;

$whatsapp = new ClientFake;

$whatsapp->phoneNumber()->requestDisplayName('Lucky Shrub');
$whatsapp->phoneNumber()->approveDisplayName()->register('123456');
$whatsapp->phoneNumber()->retrieve()->verifiedName; // 'Lucky Shrub'

$whatsapp->officialBusinessAccount()->setStatus(OfficialBusinessStatus::Approved);

$sequenceId = $whatsapp->welcomeSequences()->create('Ad', $sequence);
$whatsapp->welcomeSequences()->useInAd($sequenceId); // changes now fail with 4027012

$whatsapp->businessAccount()->subscriptions()->assertSubscribed('https://example.com/whatsapp/webhook');
$whatsapp->messages()->sentEncrypted(); // the JWEs sent
```

See [Testing with fakes](testing.md) for the rest.

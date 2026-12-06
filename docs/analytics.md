# Analytics

Read how your WhatsApp Business Account's messages, spend, calls, templates and groups are
doing. Analytics need the business account ID in the client. Meta's figures are approximate
and may differ from your invoices.

- [Messages](#messages)
- [Pricing](#pricing)
- [Calls](#calls)
- [Templates and template groups](#templates-and-template-groups)
- [Groups](#groups)
- [Testing](#testing)

| Analytics | Granularity | Looks back |
| --- | --- | --- |
| `messages()`, `pricing()`, `calls()` | Half hour, day or month | 1 year for messages and pricing |
| `templates()`, `templateGroups()`, `groups()` | Day | 90 days |

Every method takes the start and end of the range as any `DateTimeInterface`, and returns
typed data points.

## Messages

Messages sent and delivered by the account's phone numbers:

```php
use KeruStudio\WhatsAppCloudApi\Analytics\Granularity;
use KeruStudio\WhatsAppCloudApi\Analytics\MessageKind;

$points = $whatsapp->analytics()->messages(
    from: new DateTimeImmutable('-7 days'),
    to: new DateTimeImmutable(),
    granularity: Granularity::Day,
    phoneNumbers: ['15550783881'],
    countries: ['UG', 'KE'],
    kinds: [MessageKind::Template],
);

foreach ($points as $point) {
    echo $point->start->format('D'), ': ', $point->delivered, ' of ', $point->sent, PHP_EOL;
}
```

Leave out phone numbers, countries or kinds to count all of them. `MessageKind::Incoming`
counts messages users sent you.

## Pricing

Delivered messages and their approximate cost, in the account's currency. Dimensions break
the results down. The tier, pricing category and country together give each data point its
volume tier:

```php
use KeruStudio\WhatsAppCloudApi\Analytics\PricingCategory;
use KeruStudio\WhatsAppCloudApi\Analytics\PricingDimension;

$points = $whatsapp->analytics()->pricing(
    from: new DateTimeImmutable('first day of this month'),
    to: new DateTimeImmutable(),
    granularity: Granularity::Month,
    dimensions: [PricingDimension::PricingCategory, PricingDimension::Tier, PricingDimension::Country],
);

foreach ($points as $point) {
    if ($point->category() === PricingCategory::Utility && $point->tierLimit() !== null) {
        $toNextTier = $point->tierLimit() - $point->volume;
    }
}
```

`metrics`, `categories`, `types`, `phoneNumbers` and `countries` narrow the results. Cost is
missing for accounts that share a Solution Partner's credit line.

## Calls

Calls made and received, with their cost and average duration in seconds:

```php
use KeruStudio\WhatsAppCloudApi\Analytics\CallDimension;
use KeruStudio\WhatsAppCloudApi\Calling\CallDirection;

$points = $whatsapp->analytics()->calls(
    from: new DateTimeImmutable('-30 days'),
    to: new DateTimeImmutable(),
    granularity: Granularity::Day,
    dimensions: [CallDimension::Direction],
    directions: [CallDirection::UserInitiated],
);
```

## Templates and template groups

Template analytics are off until you confirm them once for the account, in WhatsApp
Manager or with the API. They can't be turned off again. Meta then tracks URL button clicks
and anonymizes chat data to improve its services:

```php
$whatsapp->analytics()->confirmTemplateAnalytics();
```

Then read up to 10 templates at a time, one day per data point:

```php
use KeruStudio\WhatsAppCloudApi\Analytics\TemplateMetric;

$page = $whatsapp->analytics()->templates(
    from: new DateTimeImmutable('-7 days'),
    to: new DateTimeImmutable(),
    templateIds: ['1421988012088524'],
    metrics: [TemplateMetric::Sent, TemplateMetric::Read, TemplateMetric::Clicked, TemplateMetric::Cost],
);

foreach ($page->items as $point) {
    $point->read;                  // reads, counted for 7 days after sending
    $point->clicks;                // ButtonClicks per button
    $point->costPerUrlButtonClick; // null without a URL button
}
```

Pass `inAccountTimeZone: true` for days in the account's time zone rather than UTC, and
`product: TemplateProduct::MarketingMessages` for sends through the Marketing Messages API,
whose conversions are in `$point->conversions` by Meta's metric name. Pass `$page->after`
as `after` for the next page.

`templateGroups()` takes up to 10 template group IDs and returns the same data points,
without conversions.

## Groups

Messages the business sent to a group, their deliveries and reads, and the participants who
joined or left, one group at a time:

```php
use KeruStudio\WhatsAppCloudApi\Analytics\GroupMetric;

$page = $whatsapp->analytics()->groups(
    from: new DateTimeImmutable('-7 days'),
    to: new DateTimeImmutable(),
    group: $groupId,
    metrics: GroupMetric::cases(),
);
```

## Testing

`ClientFake::analytics()` answers with the data points you add, those starting within the
range asked for:

```php
use KeruStudio\WhatsAppCloudApi\Responses\Analytics\MessagingDataPoint;

$whatsapp->analytics()->add(
    new MessagingDataPoint(new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-02'), sent: 120, delivered: 118),
);
```

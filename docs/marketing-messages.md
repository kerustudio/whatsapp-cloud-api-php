# Marketing Messages API

The Marketing Messages API sends marketing templates with Meta's delivery optimizations,
from the same phone number you use with Cloud API. It only sends marketing templates, and
it receives nothing: incoming messages and other message types stay on Cloud API.

Your business must be onboarded first, by accepting the Marketing Messages API terms in
WhatsApp Manager or the App Dashboard.

- [Sending](#sending)
- [Account settings](#account-settings)
- [Automatic creative optimizations](#automatic-creative-optimizations)
- [Max price](#max-price)
- [Clicks and landing page views](#clicks-and-landing-page-views)
- [Testing](#testing)

## Sending

Build the message as any [template](templates.md), and send it with `marketingMessages()`:

```php
use KeruStudio\WhatsAppCloudApi\MarketingMessages\ProductPolicy;
use KeruStudio\WhatsAppCloudApi\Messages\Template;

$sent = $whatsapp->marketingMessages()->send(
    Template::to('+16505551234')->name('weekend_offer', 'en_US'),
    policy: ProductPolicy::Strict,
    activitySharing: true,
);
```

- `policy`: until onboarding is complete, Meta sends the message through Cloud API instead.
  `ProductPolicy::Strict` refuses rather than falling back.
- `activitySharing`: whether Meta may use this message's activity, such as reads, to
  optimize delivery. Without it, the account's setting applies.
- `bidMultiplier`: scales the template's [max price](#max-price) for this message only.

You can send to a BSUID, but Meta then skips delivery optimization, and templates with a
max price need a phone number.

A new marketing template takes up to 10 minutes to sync with its ad account, and so does a
template unused for 7 days. Wait before sending it.

Status webhooks tell the two APIs apart: `$status->pricing?->sentThroughMarketingMessagesApi()`
is true for messages this API delivered.

## Account settings

These need the business account ID in the client.

```php
$settings = $whatsapp->marketingMessages()->settings();

$settings->isOnboarded();        // or isEligible()
$settings->disabledOnCloudApi;

$whatsapp->marketingMessages()->disableOnCloudApi();
$whatsapp->marketingMessages()->enableOnCloudApi();
```

Once disabled, Cloud API refuses the account's marketing templates with error 131063. Do this
only after onboarding: before the terms are signed, the Cloud API fallback is refused too.

## Automatic creative optimizations

Meta can enhance marketing messages, such as touching up images, extracting a headline or
formatting text. Every feature starts on for a template and off for the account. Opt in or
out per template:

```php
use KeruStudio\WhatsAppCloudApi\MarketingMessages\CreativeFeature;
use KeruStudio\WhatsAppCloudApi\MarketingMessages\CreativeFeatures;

$features = CreativeFeatures::make()
    ->optOut(CreativeFeature::ImageTouchups, CreativeFeature::ProductExtensions)
    ->optIn(CreativeFeature::HeadlineExtraction);

TemplateDefinition::marketing('weekend_offer', 'en_US')->body(Body::text('…'))->creativeFeatures($features);

$whatsapp->templates()->update($templateId, TemplateUpdate::make()->creativeFeatures($features));
```

Or for the whole account:

```php
$whatsapp->marketingMessages()->updateCreativeFeatures($features);
```

Read them back with `$whatsapp->templates()->optimization($templateId)->creativeFeatures` or
`settings()->creativeFeatures`; `isOptedIn(CreativeFeature::ImageTouchups)` is null when
Meta didn't report a feature.

## Max price

A max price caps what each delivery of a marketing template may cost; Meta charges that or
less. It's set per 1,000 deliveries in the smallest unit of the account's currency, so $0.05
a delivery is `5000`:

```php
use KeruStudio\WhatsAppCloudApi\MarketingMessages\MaxPrice;

$price = MaxPrice::perThousandDeliveries(5000)->withCountryMultipliers(['IN' => 1.2, 'MX' => 0.8]);

TemplateDefinition::marketing('seasonal_sale', 'en')->body(Body::text('…'))->maxPrice($price);
```

Countries without a multiplier pay the plain max price. Change it later, or go back to the
published rates:

```php
$whatsapp->templates()->update($templateId, TemplateUpdate::make()->maxPrice(MaxPrice::perThousandDeliveries(6000)));
$whatsapp->templates()->update($templateId, TemplateUpdate::make()->rateCardPricing());
```

A new price without multipliers keeps the template's current ones,
`withoutCountryMultipliers()` removes them, and new ones replace them all. Meta takes up to
an hour to apply a change.

Templates with a max price can only be sent through this API. Lower or raise the price for
one message with `bidMultiplier`; Meta's advice is a template price at the most you'd pay
and multipliers below 1:

```php
$whatsapp->marketingMessages()->send($template, bidMultiplier: 0.5);
```

Estimate deliveries and costs at several prices from the last 1, 7, 14 or 28 days:

```php
use KeruStudio\WhatsAppCloudApi\MarketingMessages\ReachWindow;

$estimate = $whatsapp->marketingMessages()->estimateReach(['IN'], ReachWindow::Week);

foreach ($estimate->estimates as $point) {
    echo "{$point->maxPrice}: {$point->deliveriesLowerBound}–{$point->deliveriesUpperBound} deliveries\n";
}
```

Delivered and read statuses of max price messages carry their estimated cost in
`$status->pricing?->cost` and `currency`, and [template analytics](analytics.md#templates-and-template-groups)
report the spend in `amountSpentAtMaxPrice`.

## Clicks and landing page views

Meta reports taps on marketing messages, and landing pages opened in WhatsApp's in-app
browser, in `messages` webhooks:

```php
foreach ($notification->linkClicks() as $click) {
    $click->onCallToAction(); // or onBody()
    $click->clickId;          // also added to the URL the user opened
}

foreach ($notification->landingPageViews() as $view) {
    $view->follows($click);   // matched by tracking token, or else by click ID
}
```

They arrive in either order, and a view may come without its click. Both are also in
`updates()`, so the router hands them to handlers. Meta adds new action types over time; ones
this package doesn't know are skipped.

## Testing

`ClientFake::marketingMessages()` records sends for an onboarded account:

```php
$fake->marketingMessages()->send($template, policy: ProductPolicy::Strict);

$fake->marketingMessages()->sent()[0]->policy; // ProductPolicy::Strict
```

Set what it reports with `setOnboardingStatus('ELIGIBLE')` and `setReachEstimate($estimate)`.
`templates()->optimization()` follows Meta's max price update rules.

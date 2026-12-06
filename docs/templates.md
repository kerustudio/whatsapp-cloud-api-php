# Templates

Templates are messages Meta has approved in advance. They are the only messages you can send
outside the 24-hour customer service window, the time since the user last wrote to you.

- [Sending a template](#sending-a-template)
- [Headers, buttons and other values](#headers-buttons-and-other-values)
- [Special templates](#special-templates)
- [Defining templates](#defining-templates)
- [Managing templates](#managing-templates)
- [Review and status updates](#review-and-status-updates)

## Sending a template

Name the template and its language, then give values for its variables only:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Template;

// Named parameters: {{first_name}}, {{order_number}}
$whatsapp->messages()->send(
    Template::to('+16505551234')
        ->name('order_confirmation', 'en_US')
        ->body(['first_name' => 'Asha', 'order_number' => 'A1042']),
);

// Positional parameters: {{1}}, {{2}}
$whatsapp->messages()->send(
    Template::to('+16505551234')
        ->name('coupon_expiration_reminder', 'en')
        ->body(['SUMMER20', 10]),
);
```

Strings and numbers become text values. A template without variables needs only `name()`.

## Headers, buttons and other values

`Parameter` covers values other than plain text:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Templates\Parameter;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateButton;

$whatsapp->messages()->send(
    Template::to('+16505551234')
        ->name('reservation_confirmation', 'en_US')
        ->header(Parameter::image('https://example.com/table.jpg'))
        ->body([
            'number_of_guests' => 4,
            'day' => 'Saturday',
            'date' => 'August 30th, 2025',
            'time' => Parameter::dateTime('7:30 pm'),
        ])
        ->button(TemplateButton::url(0, 'A1042'))
        ->button(TemplateButton::quickReply(1, 'cancel-A1042')),
);
```

| Value | Builds |
| --- | --- |
| `Parameter::text($text)` | Text, as plain strings do. |
| `Parameter::currency('USD', 1299000, '$1,299.00')` | An amount in thousandths of the currency unit (Meta's `amount_1000`), with the text shown. |
| `Parameter::dateTime('7:30 pm')` | A date or time, always shown as the text given. |
| `Parameter::image()`, `video()`, `document()` | A media header, by uploaded media ID or `https://` URL. |
| `Parameter::location($latitude, $longitude, $name, $address)` | A location header. |
| `Parameter::product($catalogId, $retailerId)` | A product header. |

Buttons are addressed by their position in the template, from 0:

| Button | Value |
| --- | --- |
| `TemplateButton::url($index, $value)` | The end of a URL with a variable. The value is percent-encoded for you; use `encodedUrl()` for one that already is. |
| `TemplateButton::quickReply($index, $payload)` | The payload that comes back in the webhook when tapped. |
| `TemplateButton::copyCode($index, $code)` | The code a copy code button copies. |
| `TemplateButton::flow($index, $token, $data)` | The flow token and the first screen's data. See [Flows](flows.md). |

Buttons without variables, such as phone number buttons, need no value.

## Special templates

```php
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateCard;

// Authentication: the code goes into the body and the copy code or one-tap button.
$whatsapp->messages()->send(
    Template::to('+16505551234')->name('login_code', 'en_US')->oneTimePassword('482913'),
);

// Limited-time offer: when the offer ends.
$whatsapp->messages()->send(
    Template::to('+16505551234')
        ->name('summer_sale', 'en_US')
        ->offerExpiresAt(new DateTimeImmutable('+2 days'))
        ->button(TemplateButton::copyCode(0, 'SUMMER20')),
);

// Media card carousel: one value set per card, in order.
$whatsapp->messages()->send(
    Template::to('+16505551234')
        ->name('new_arrivals', 'en_US')
        ->body(['Asha'])
        ->cards(
            TemplateCard::image('https://example.com/aloe.jpg')->button(TemplateButton::quickReply(0, 'aloe')),
            TemplateCard::image('https://example.com/fern.jpg')->button(TemplateButton::quickReply(0, 'fern')),
        ),
);
```

Templates for catalogs and products are covered in [Commerce](commerce.md), and order
details and payment request templates in [Payments](payments.md).

Groups accept text and media templates; see [Sending messages](messages.md#groups).

## Defining templates

`TemplateDefinition` builds a template to submit for review. It checks Meta's component
rules as you build it: lengths, variables and their examples, button limits and which
components each category allows.

```php
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Body;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Button;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Footer;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Header;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateDefinition;

$template = TemplateDefinition::utility('order_confirmation', 'en_US')
    ->header(Header::text('Order {{order_number}}', ['order_number' => 'A1042']))
    ->body(Body::text('Thanks, {{first_name}}! Your order is confirmed and ships tomorrow.', [
        'first_name' => 'Asha',
    ]))
    ->footer(Footer::text('Lucky Shrub'))
    ->buttons(
        Button::url('Track order', 'https://example.com/orders/{{1}}', 'https://example.com/orders/A1042'),
        Button::phoneNumber('Call us', '+16505550100'),
    );

$created = $whatsapp->templates()->create($template);
```

Variables are either all named (`{{first_name}}`) or all positional (`{{1}}`, `{{2}}`), and
each needs an example for review. A URL button may end with one variable, `{{1}}`, whose
value is given at send time.

The three categories each have a factory:

```php
TemplateDefinition::marketing('summer_sale', 'en_US');
TemplateDefinition::utility('order_update', 'en_US');
TemplateDefinition::authentication('login_code', 'en_US')
    ->body(Body::authentication())
    ->footer(Footer::codeExpiration(10))
    ->buttons(Button::copyCodeOtp());
```

Other buttons include `Button::quickReply()`, `copyCode()`, `flow()`, `oneTapOtp()` and
`zeroTapOtp()`. `timeToLive()` sets how long Meta keeps trying to deliver the message, and
`allowCategoryChange()` lets Meta recategorise the template instead of rejecting it.

### Media headers

A media header needs a sample file uploaded with the Resumable Upload API, which needs your
app ID (see [Configuration](../README.md#configuration)):

```php
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;

$handle = $whatsapp->uploads()->upload(MediaFile::fromPath(__DIR__.'/sample-banner.jpg'));

$template = TemplateDefinition::marketing('spring_sale', 'en_US')
    ->header(Header::image($handle))
    ->body(Body::text('Our spring sale starts today!'));
```

The handle is only a sample for review; the image itself is chosen when sending, with
`Parameter::image()`.

## Managing templates

```php
use KeruStudio\WhatsAppCloudApi\Templates\Definition\TemplateUpdate;
use KeruStudio\WhatsAppCloudApi\Templates\TemplateStatus;

$page = $whatsapp->templates()->list(status: TemplateStatus::Approved, limit: 50);

foreach ($page->items as $template) {
    echo "{$template->name} ({$template->language}): {$template->statusValue}\n";
}

if ($page->hasMore) {
    $next = $whatsapp->templates()->list(status: TemplateStatus::Approved, limit: 50, after: $page->after);
}

$template = $whatsapp->templates()->retrieve($templateId);

$whatsapp->templates()->update($templateId, TemplateUpdate::make()->body(Body::text('Thanks for your order!')));

$whatsapp->templates()->deleteById($templateId, 'order_confirmation'); // one language
$whatsapp->templates()->deleteMany($firstId, $secondId);              // up to 100 IDs
$whatsapp->templates()->delete('summer_sale');                        // every language
```

An update replaces all of the template's components at once. Only approved, rejected and
paused templates can be edited; an approved template can be edited up to 10 times in 30
days and once in 24 hours, and its category can't change.

### Button click tracking

Meta tracks clicks on URL buttons for template analytics. Turn it off when creating a
template, or later with its current category, since a different category sends the
template back to review:

```php
TemplateDefinition::marketing('summer_sale', 'en')->body(Body::text('…'))->withoutLinkTracking();

$whatsapp->templates()->update($templateId, TemplateUpdate::make()
    ->category(TemplateCategory::Marketing)
    ->linkTracking(false));
```

## Template Library

The Template Library holds ready-made utility and authentication templates. Their content
is fixed and already categorized, so Meta usually approves them at once. Search it by
text, topic, use case, industry, language, name or category:

```php
$page = $whatsapp->templates()->searchLibrary('delivery', topic: 'ORDER_MANAGEMENT', industry: 'E_COMMERCE');

foreach ($page->items as $template) {
    echo "{$template->name}: {$template->body}\n";
}
```

Each library template lists its body parameters with a sample and a type, such as `TEXT`,
`AMOUNT` or `DATE`. Meta checks the values you send against those types.

Create your own template from one, giving your website and phone number for its buttons:

```php
use KeruStudio\WhatsAppCloudApi\Templates\Library\LibraryButton;
use KeruStudio\WhatsAppCloudApi\Templates\Library\LibraryTemplate;

$whatsapp->templates()->createFromLibrary(
    LibraryTemplate::make('my_delivery_update', 'delivery_update_1', 'en_US')
        ->buttons(
            LibraryButton::url('https://example.com/orders/{{1}}', 'https://example.com/orders/123'),
            LibraryButton::phoneNumber('+256700000000'),
        ),
);
```

Authentication templates take one-time password buttons, `LibraryButton::copyCodeOtp()`,
`oneTapOtp()` or `zeroTapOtp()`, and optional lines: `withSecurityRecommendation()`,
`withContactNumber()` and `codeExpiresAfter($minutes)`.

## Comparing, archiving and migrating

Compare two templates by how often each was blocked for how often it was sent, over the
last 7, 30, 60 or 90 days. Each needs at least 1,000 sends in that time:

```php
use KeruStudio\WhatsAppCloudApi\Templates\ComparisonWindow;

$comparison = $whatsapp->templates()->compare($firstId, $secondId, ComparisonWindow::Month);

$comparison->lowerBlockRate();      // the ID of the template blocked less
$comparison->sends[$firstId];       // how often it was sent
$comparison->topBlockReasons[$firstId]; // such as SPAM
```

Archived templates can't be sent, and Meta deletes them 28 days later unless you unarchive
them. Meta also archives templates unused for 12 months. Both take up to 100 IDs and report
each template that failed:

```php
$result = $whatsapp->templates()->archive($firstId, $secondId);

foreach ($result->failed as $templateId => $reason) {
    // "Only approved or rejected templates can be archived"
}

$whatsapp->templates()->unarchive($firstId);
```

Migration recreates approved templates from another business account of the same business
in this one, 500 per page:

```php
$result = $whatsapp->templates()->migrateFrom($sourceAccountId, page: 0);
$retry = $whatsapp->templates()->migrateFrom($sourceAccountId, array_keys($result->failed));
```

## Template groups

Template groups measure a set of templates together in
[template group analytics](analytics.md#templates-and-template-groups). Names are unique,
and a template is in one group at most:

```php
$groupId = $whatsapp->templateGroups()->create('Black Friday', [$firstId, $secondId], description: 'Sale templates');

$whatsapp->templateGroups()->update($groupId, add: [$thirdId], remove: [$firstId]);

$group = $whatsapp->templateGroups()->retrieve($groupId); // with the first page of its templates

$whatsapp->templateGroups()->delete($groupId); // its templates stay
```

## Review and status updates

`create()` returns a `TemplateCreation` with the template's `id`, and its `status()` and
`category()` as Meta assigned them. Review can take up to 24
hours. The outcome, and later changes to quality, category or status, arrive as webhooks:
`TemplateStatusUpdate`, `TemplateQualityUpdate`, `TemplateCategoryUpdate` and
`TemplateComponentsUpdate`. See [Receiving webhooks](webhooks.md).

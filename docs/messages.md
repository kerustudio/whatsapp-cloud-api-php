# Sending messages

Every message is built with a builder named after its type and sent with
`$whatsapp->messages()->send()`. Builders are immutable: each method returns a changed copy,
so a half-built message can be reused.

```php
use KeruStudio\WhatsAppCloudApi\Messages\Text;

$greeting = Text::make()->body('Thanks for getting in touch!');

$whatsapp->messages()->send($greeting->withRecipient('+16505551234'));
$whatsapp->messages()->send($greeting->withRecipient('+447700900123'));
```

Builders check Meta's rules as you call them, so a body that is too long or a fourth reply
button throws `InvalidMessage` before any request is made.

- [Recipients](#recipients)
- [Text](#text)
- [Media](#media)
- [Location, contacts, reactions and stickers](#location-contacts-reactions-and-stickers)
- [Interactive messages](#interactive-messages)
- [Replies, read receipts and typing](#replies-read-receipts-and-typing)
- [Groups](#groups)
- [The send response](#the-send-response)

## Recipients

`to()` takes whoever the message is for:

```php
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;

Text::to('+16505551234');                     // a phone number, in any common format
Text::to('US.13491208655302741918');          // a business-scoped user ID (BSUID)
Text::to(User::withPhone('+16505551234'));
Text::to(User::withBsuid('US.13491208655302741918'));
Text::to(Group::id($groupId));
Text::to($incomingMessage->chat());           // back to the chat a message came from
```

A `User` from a webhook carries the BSUID and, when the user shares it, the phone number.
Both are sent, and Meta uses the phone number when it has both.

## Text

```php
$whatsapp->messages()->send(
    Text::to('+16505551234')
        ->body("Your order has shipped! Track it here: https://example.com/track/A1042")
        ->withLinkPreview(),
);
```

The body takes up to 4096 characters and WhatsApp formatting such as `*bold*` and
`_italic_`. `withLinkPreview()` shows a preview of the first link when WhatsApp can fetch
one.

## Media

Images, videos, audio, documents and stickers take a media ID from an upload, or a public
`https://` URL:

```php
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Messages\Audio;
use KeruStudio\WhatsAppCloudApi\Messages\Document;
use KeruStudio\WhatsAppCloudApi\Messages\Image;
use KeruStudio\WhatsAppCloudApi\Messages\Video;

$whatsapp->messages()->send(
    Image::to('+16505551234')->media('https://example.com/menu.jpg')->caption("Today's menu"),
);

$invoice = $whatsapp->media()->upload(MediaFile::fromPath('/var/invoices/1042.pdf'));

$whatsapp->messages()->send(
    Document::to('+16505551234')->media($invoice)->filename('invoice-1042.pdf')->caption('Your invoice'),
);

$whatsapp->messages()->send(Video::to('+16505551234')->media($videoId));
$whatsapp->messages()->send(Audio::to('+16505551234')->media($recordingId)->asVoiceMessage());
```

A string starting with `http://` or `https://` is treated as a URL and anything else as a
media ID. Uploading once and sending by ID is faster when you send the same file often.
`MediaFile` also reads from a string (`fromContents()`) or a PSR-7 stream (`fromStream()`).

To fetch media a user sent you, see [Downloading media](webhooks.md#downloading-media).

## Location, contacts, reactions and stickers

```php
use KeruStudio\WhatsAppCloudApi\Messages\Contacts;
use KeruStudio\WhatsAppCloudApi\Messages\Contacts\Contact;
use KeruStudio\WhatsAppCloudApi\Messages\Location;
use KeruStudio\WhatsAppCloudApi\Messages\Reaction;
use KeruStudio\WhatsAppCloudApi\Messages\Sticker;

$whatsapp->messages()->send(
    Location::to('+16505551234')
        ->at(37.4847, -122.1477)
        ->name('Lucky Shrub')
        ->address('1 Hacker Way, Menlo Park, CA 94025'),
);

$whatsapp->messages()->send(
    Contacts::to('+16505551234')->contact(
        Contact::named('Lucky Shrub Support')
            ->phone('+16505550100', type: 'WORK', waId: '16505550100')
            ->email('support@example.com', type: 'WORK'),
    ),
);

$whatsapp->messages()->send(Reaction::to('+16505551234')->react($messageId, '👍'));
$whatsapp->messages()->send(Reaction::to('+16505551234')->remove($messageId));
$whatsapp->messages()->send(Sticker::to('+16505551234')->media($stickerId));
```

A contact phone with a WhatsApp ID shows Message and Save buttons; without one, WhatsApp
offers to invite the contact. `remove()` takes your reaction back by sending an empty emoji.

## Interactive messages

Interactive messages carry buttons or lists the user taps. Their answers arrive as webhooks:
see [Receiving webhooks](webhooks.md).

### Reply buttons

Up to 3 buttons, each with an ID that comes back when tapped:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Header;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ReplyButtons;

$whatsapp->messages()->send(
    ReplyButtons::to('+16505551234')
        ->header(Header::image('https://example.com/table.jpg'))
        ->body('Your table for 4 is ready to book for 7:30 pm.')
        ->footer('Lucky Shrub Eatery')
        ->button('confirm', 'Book it')
        ->button('later', 'Another time'),
);
```

### Lists

Up to 10 rows across up to 10 sections, opened from a button:

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ListMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ListRow;

$whatsapp->messages()->send(
    ListMessage::to('+16505551234')
        ->header('Shipping')
        ->body('How fast do you need it?')
        ->buttonLabel('Choose')
        ->section(
            'Standard',
            new ListRow('ground', 'Ground', '5 to 7 days'),
            new ListRow('two_day', 'Two day', '2 days'),
        )
        ->section('Express', new ListRow('next_day', 'Next day', 'Order by 2 pm')),
);
```

### Call-to-action links

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\CtaUrl;

$whatsapp->messages()->send(
    CtaUrl::to('+16505551234')
        ->body('Your boarding pass is ready.')
        ->button('Open boarding pass', 'https://example.com/boarding/A1042'),
);
```

### Media carousels

Two to ten cards, each with an image or video. Every card needs the same buttons: one URL
button each, or the same number of quick replies each.

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\CarouselCard;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\MediaCarousel;

$card = fn (string $image, string $name, string $url): CarouselCard => CarouselCard::image($image)
    ->body($name)
    ->urlButton('Shop', $url);

$whatsapp->messages()->send(
    MediaCarousel::to('+16505551234')
        ->body('New this week')
        ->card($card('https://example.com/aloe.jpg', 'Blue Elf Aloe', 'https://example.com/aloe'))
        ->card($card('https://example.com/fern.jpg', 'Bird’s Nest Fern', 'https://example.com/fern')),
);
```

### Location and contact requests

```php
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ContactInfoRequest;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\LocationRequest;

$whatsapp->messages()->send(LocationRequest::to('+16505551234')->body('Where should we deliver?'));

// For users who wrote to you through your username: asks them to share their phone number.
$whatsapp->messages()->send(ContactInfoRequest::to($user)->body('Can we have your number for delivery updates?'));
```

### More interactive messages

These have their own guides:

- **Flows**: `Messages\Interactive\Flow` opens a WhatsApp Flow. See [Flows](flows.md).
- **Catalogs and products**: `Catalog`, `Product`, `ProductList` and `ProductCarousel`. See
  [Commerce](commerce.md).
- **Address messages and call permission requests**: `AddressMessage` and
  `CallPermissionRequest`. See [Commerce](commerce.md).
- **Payments**: `OrderDetailsMessage` and `OrderStatusMessage`. See [Payments](payments.md).

## Replies, read receipts and typing

Show a message as a reply to one the user sent:

```php
$whatsapp->messages()->send(
    Text::to($message->chat())->body('Yes, it comes in blue too.')->replyTo($message->id),
);
```

Mark a message as read, optionally showing the typing indicator while you prepare an answer
(it lasts until you reply, or 25 seconds):

```php
$whatsapp->messages()->markAsRead($message->id, showTyping: true);
```

## Groups

Groups accept text, media and text or media templates: the messages implementing
`SendableToGroup`. Anything else sent to a group throws `UnsupportedInGroups` before a
request is made.

```php
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Messages\Pin;

$group = Group::id($groupId);

$sent = $whatsapp->messages()->send(Text::to($group)->body('Welcome, everyone!'));

$whatsapp->messages()->send(Pin::to($group)->pin($sent->messageId, days: 7));
```

A group holds up to 3 pinned messages; pinning a fourth unpins the oldest. Creating and
managing groups is covered in [Groups](groups.md).

## The send response

`send()` returns a `SendResponse`:

| Property | Meaning |
| --- | --- |
| `messageId` | The `wamid` that status webhooks for this message carry. |
| `input` | The recipient as you gave it. |
| `waId` | The user's WhatsApp ID, when Meta returns it. |
| `userId`, `parentUserId` | The user's BSUID and parent BSUID, when Meta returns them. |
| `pacingStatus` | `held_for_quality_assessment` when Meta holds a template message back; see `isPaced()`. |
| `raw` | Meta's whole answer. |

Meta accepting a message doesn't mean it was delivered. Delivery, reads and failures arrive
later as status webhooks; see [Receiving webhooks](webhooks.md).

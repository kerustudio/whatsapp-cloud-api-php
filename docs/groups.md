# Groups, BSUIDs and usernames

- [Identifying users](#identifying-users)
- [When users change their number](#when-users-change-their-number)
- [The contact book](#the-contact-book)
- [Your business username](#your-business-username)
- [Blocking users](#blocking-users)
- [Groups](#groups)
- [Group webhooks](#group-webhooks)

## Identifying users

WhatsApp users can adopt a username, which shows instead of their phone number. Webhooks
then leave the phone number out, unless your business phone number messaged or called them
in the last 30 days. Every webhook carries the user's **business-scoped user ID** (BSUID)
instead, such as `US.13491208655302741918`: unique to your business portfolio, whether or not
the number is shared.

Webhooks give you a `User` with whatever Meta sent:

```php
$user = $message->from;

$user?->phone;          // '16505551234', or null when the number is hidden
$user?->userId;         // Bsuid, such as US.13491208655302741918
$user?->parentUserId;   // Bsuid, when your portfolios use parent BSUIDs
$user?->username;       // their username, if they have one
$user?->name;           // their profile name
```

Store the BSUID as the user's key, and the phone number only when you get it. Every call
that takes a recipient accepts a phone number, a BSUID or a `User`:

```php
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Messages\Text;

Text::to('US.13491208655302741918');
Text::to(Bsuid::from('US.13491208655302741918'));
Text::to(User::withBsuid('US.13491208655302741918'));
Text::to(new User(phone: '+16505551234', userId: Bsuid::from('US.13491208655302741918')));
```

`Bsuid::from()` checks the format: a two-letter country code, a period and up to 128
letters and digits. Parent BSUIDs, such as `US.ENT.11815799212886844830`, identify a user
across linked business portfolios; `isParent()` tells them apart. `$user->is($other)`
compares two users by BSUID, then parent BSUID, then phone number.

To ask a user who wrote through their username for their number, send a
`ContactInfoRequest`; see [Sending messages](messages.md#location-and-contact-requests).

## When users change their number

A new phone number also gives the user a new BSUID. Meta tells you with a system message,
so you can move what you stored to the new identity:

```php
use KeruStudio\WhatsAppCloudApi\Routing\Filter;
use KeruStudio\WhatsAppCloudApi\Routing\Router;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\SystemMessage;

$router = Router::make()->on(Filter::of(SystemMessage::class), function (SystemMessage $change): void {
    if ($change->isUserIdChange() || $change->isNumberChange()) {
        $previous = $change->previousUserId;   // the BSUID you stored
        $current = $change->userId;            // the BSUID to use from now on
        $newPhone = $change->newPhone;         // only when the new number can be shared
    }
});
```

## The contact book

Meta keeps a contact book for your business portfolio: the phone number of every user any
of your numbers talks to, so webhooks keep carrying it after the user adopts a username.
Entries are keyed by BSUID; parent BSUIDs aren't accepted.

```php
if ($whatsapp->contactBook()->has('US.13491208655302741918')) {
    // Meta holds this user's phone number.
}

$whatsapp->contactBook()->delete('US.13491208655302741918');
```

`has()` is false for a BSUID that is unknown or out of date. `delete()` returns whether
there was an entry to remove.

## Your business username

Your business phone number can have a username too. It doesn't hide your phone number.

```php
$current = $whatsapp->username()->current();

if (! $current->hasUsername()) {
    $suggestions = $whatsapp->username()->suggestions();   // reserved for your portfolio
    $requested = $whatsapp->username()->request($suggestions[0] ?? 'luckyshrub');
}
```

`request()` checks Meta's format first: 3 to 35 lowercase letters, digits, periods and
underscores, with at least one letter, no period at the start, end or twice in a row, and
no `www.` start or domain ending. A number can change its username twice in 14 days, or 10
times for usernames from `suggestions()`; deleting it doesn't reset that count. Pass
`transfer: true` to move a username from another phone number of the same portfolio.

`status()` on the result is `Reserved` while the username is held for your number but not
yet visible, and `Approved` once it is, which shows to users once usernames launch in their
country. Later changes arrive as `UsernameUpdate` webhooks on the
`business_username_updates` field.

## Blocking users

```php
$result = $whatsapp->blockedUsers()->block('+16505551234', 'US.13491208655302741918');

if (! $result->isComplete()) {
    foreach ($result->failed as $failure) {
        error_log("Could not block {$failure->input}");
    }
}

$whatsapp->blockedUsers()->unblock('+16505551234');

$blocked = $whatsapp->blockedUsers()->list();
```

Only users who messaged you in the last 24 hours can be blocked, and the blocklist holds up
to 64,000 users. When some users in a call fail, the others still succeed: the result says
which, rather than throwing.

## Groups

Your business can create groups of up to 8 participants. Groups are invite-only: send people
the invite link, as there is no way to add them directly.

```php
use KeruStudio\WhatsAppCloudApi\Groups\JoinApprovalMode;

$request = $whatsapp->groups()->create(
    'Lucky Shrub VIP',
    description: 'Early access to new plants',
    joinApprovalMode: JoinApprovalMode::ApprovalRequired,
);
```

Creating a group is asynchronous: `create()` returns a request ID, and the group's ID and
invite link arrive in a `GroupCreated` webhook carrying the same request ID. From then on:

```php
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;

$group = Group::id($groupId);

$info = $whatsapp->groups()->retrieve($group);          // subject, participants, settings
$link = $whatsapp->groups()->inviteLink($group);
$link = $whatsapp->groups()->resetInviteLink($group);   // earlier links stop working

$whatsapp->groups()->update($group, subject: 'Lucky Shrub Insiders');
$whatsapp->groups()->updatePicture($group, MediaFile::fromPath(__DIR__.'/group.jpg'));
$whatsapp->groups()->removeParticipants($group, 'US.13491208655302741918');

$page = $whatsapp->groups()->joinRequests($group);
$whatsapp->groups()->approveJoinRequests($group, ...array_map(fn ($request) => $request->id, $page->items));

$whatsapp->groups()->delete($group);
```

`list()` pages through your groups. Removed participants can't rejoin through the invite
link. Rejected join requests can be made again. The picture must be a square JPEG of at
least 192×192 pixels and at most 5 MB. Deleting a group removes everyone in it, your
business included.

Groups accept text, media and text or media templates; see
[Sending messages](messages.md#groups) for sending and pinning.

## Group webhooks

Subscribe to the group fields to hear about your groups. Each event is a `GroupEvent` with
its `group`, `at`, the `requestId` of your request it answers, and `errors` when it failed
(see `failed()`):

| Class | When |
| --- | --- |
| `GroupCreated` | A group you asked for was created: `inviteLink`, `subject`, `description`. |
| `GroupDeleted` | A group you deleted is gone. |
| `ParticipantsJoined` | People joined through the link, or their requests were approved. |
| `ParticipantsRemoved` | People left or were removed: `removed`, `failed`, and `participantLeft()`. |
| `JoinRequestUpdated` | Someone asked to join, or withdrew (`isWithdrawn()`). |
| `GroupSettingsUpdated` | Your subject, description or picture change, each with its own outcome. |
| `GroupSuspensionChanged` | WhatsApp suspended the group or lifted it (`isSuspended()`). |

```php
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\GroupCreated;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\JoinRequestUpdated;

$router = Router::make()
    ->on(Filter::of(GroupCreated::class), function (GroupCreated $created): void {
        if ($created->failed()) {
            error_log("Group request {$created->requestId} failed");

            return;
        }

        // Store $created->group and share $created->inviteLink.
    })
    ->on(Filter::of(JoinRequestUpdated::class), function (JoinRequestUpdated $request) use ($whatsapp): void {
        if (! $request->isWithdrawn() && $request->group !== null && $request->joinRequestId !== null) {
            $whatsapp->groups()->approveJoinRequests($request->group, $request->joinRequestId);
        }
    });
```

Messages users send in a group arrive like any other, with `group` set; reply to them with
`Text::to($message->chat())`, and route them with `Filter::message()->inGroup()`.

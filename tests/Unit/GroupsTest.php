<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMedia;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Groups\JoinApprovalMode;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Messages\Pin;
use KeruStudio\WhatsAppCloudApi\Messages\Template;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\Parameter;

const GROUP_ID = 'Y2FwaV9ncm91cDoxNzA1NTU1MDEzOToxMjAzNjM0MDQ2OTQyMzM4MjAZD';

const GROUP_URL = 'https://graph.facebook.com/v27.0/'.GROUP_ID;

it('asks Meta to create a group and returns the request ID', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['messaging_product' => 'whatsapp', 'request_id' => '7fe3d1a2b94c'])]);

    $creation = $client->groups()->create('  Spa members ', 'Offers for members', JoinApprovalMode::ApprovalRequired);

    expect($creation->requestId)->toBe('7fe3d1a2b94c')
        ->and($graph->request()->getMethod())->toBe('POST')
        ->and((string) $graph->request()->getUri())->toBe('https://graph.facebook.com/v27.0/106540352242922/groups')
        ->and($graph->body())->toBe([
            'messaging_product' => 'whatsapp',
            'subject' => 'Spa members',
            'join_approval_mode' => 'approval_required',
            'description' => 'Offers for members',
        ]);
});

it('refuses groups Meta would reject', function (Closure $create, string $message): void {
    [$client] = fakeGraph([]);

    expect(fn () => $create($client->groups()))->toThrow(InvalidRequest::class, $message);
})->with([
    'blank subject' => [fn ($groups) => $groups->create('   '), 'group subject is empty'],
    'long subject' => [fn ($groups) => $groups->create(str_repeat('a', 129)), 'at most 128'],
    'long description' => [fn ($groups) => $groups->create('Spa', str_repeat('a', 2049)), 'at most 2048'],
    'page size' => [fn ($groups) => $groups->list(limit: 1025), 'between 1 and 1024'],
    'empty update' => [fn ($groups) => $groups->update(GROUP_ID), 'needs a subject or a description'],
    'no one to remove' => [fn ($groups) => $groups->removeParticipants(GROUP_ID), 'between 1 and 8'],
    'nine to remove' => [fn ($groups) => $groups->removeParticipants(GROUP_ID, ...array_map(static fn (int $n): string => '1650555123'.$n, range(0, 8))), 'between 1 and 8'],
    'no join requests' => [fn ($groups) => $groups->approveJoinRequests(GROUP_ID), 'join request list is empty'],
    'blank join request' => [fn ($groups) => $groups->rejectJoinRequests(GROUP_ID, ' '), 'join request ID is empty'],
]);

it('lists active groups a page at a time', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'data' => ['groups' => [
            ['id' => GROUP_ID, 'subject' => 'Spa members', 'created_at' => '1755548877'],
            ['subject' => 'No ID, skipped'],
        ]],
        'paging' => [
            'cursors' => ['after' => 'MTAxNTExOTQ1MjAwNzI5NDE=', 'before' => 'NDMyNzQyODI3OTQw'],
            'next' => 'https://graph.facebook.com/v27.0/106540352242922/groups?limit=25&after=MTAxNTExOTQ1MjAwNzI5NDE=',
        ],
    ])]);

    $page = $client->groups()->list(limit: 25, after: 'NDMyNzQyODI3OTQw');

    expect($graph->request()->getUri()->getQuery())->toBe('limit=25&after=NDMyNzQyODI3OTQw')
        ->and($page->items)->toHaveCount(1)
        ->and($page->items[0]->group->id)->toBe(GROUP_ID)
        ->and($page->items[0]->subject)->toBe('Spa members')
        ->and($page->items[0]->createdAt?->getTimestamp())->toBe(1755548877)
        ->and($page->after)->toBe('MTAxNTExOTQ1MjAwNzI5NDE=')
        ->and($page->before)->toBe('NDMyNzQyODI3OTQw')
        ->and($page->hasMore)->toBeTrue();
});

it('retrieves a group with every field and its participants', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'messaging_product' => 'whatsapp',
        'id' => GROUP_ID,
        'subject' => 'Spa members',
        'description' => 'Offers for members',
        'creation_timestamp' => 1755548877,
        'suspended' => false,
        'total_participant_count' => 2,
        'participants' => [
            ['wa_id' => '16505551234', 'user_id' => 'US.13491208655302741918'],
            ['user_id' => 'US.10492817365520194823', 'parent_user_id' => 'US.ENT.11815799212886844830', 'username' => 'realsheenanelson'],
        ],
        'join_approval_mode' => 'auto_approve',
    ])]);

    $group = $client->groups()->retrieve(Group::id(GROUP_ID));
    parse_str($graph->request()->getUri()->getQuery(), $query);

    expect($query['fields'])->toBe('subject,description,suspended,creation_timestamp,participants,total_participant_count,join_approval_mode')
        ->and($group->subject)->toBe('Spa members')
        ->and($group->joinApprovalMode)->toBe(JoinApprovalMode::AutoApprove)
        ->and($group->suspended)->toBeFalse()
        ->and($group->participantCount)->toBe(2)
        ->and($group->participants[0]->phone)->toBe('16505551234')
        ->and($group->participants[1]->phone)->toBeNull()
        ->and($group->participants[1]->username)->toBe('realsheenanelson')
        ->and($group->participants[1]->parentUserId?->value)->toBe('US.ENT.11815799212886844830');
});

it('reads the sample response, which sends every value as a string', function (): void {
    [$client] = fakeGraph([graphJson(['id' => GROUP_ID, 'creation_timestamp' => '1755548877', 'suspended' => 'true', 'total_participant_count' => '6'])]);

    $group = $client->groups()->retrieve(GROUP_ID);

    expect($group->suspended)->toBeTrue()
        ->and($group->participantCount)->toBe(6)
        ->and($group->createdAt?->getTimestamp())->toBe(1755548877);
});

it('updates the subject and description', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true])]);

    $client->groups()->update(GROUP_ID, subject: 'Watch Enthusiasts', description: 'Reviews and news');

    expect($graph->request()->getMethod())->toBe('POST')
        ->and((string) $graph->request()->getUri())->toBe(GROUP_URL)
        ->and($graph->body())->toBe(['messaging_product' => 'whatsapp', 'subject' => 'Watch Enthusiasts', 'description' => 'Reviews and news']);
});

it('uploads a JPEG as the group picture', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true])]);

    $client->groups()->updatePicture(GROUP_ID, MediaFile::fromContents('jpeg-bytes', 'square.jpg'));
    $body = (string) $graph->request()->getBody();

    expect((string) $graph->request()->getUri())->toBe(GROUP_URL)
        ->and($body)->toContain("name=\"messaging_product\"\r\n\r\nwhatsapp\r\n")
        ->and($body)->toContain("name=\"file\"; filename=\"square.jpg\"\r\nContent-Type: image/jpeg\r\n\r\njpeg-bytes\r\n");
});

it('refuses group pictures that are not JPEG', function (): void {
    [$client] = fakeGraph([]);

    $client->groups()->updatePicture(GROUP_ID, MediaFile::fromContents('png-bytes', 'square.png'));
})->throws(InvalidMedia::class, 'must be a JPEG, not [image/png]');

it('deletes a group', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true])]);

    $client->groups()->delete(GROUP_ID);

    expect($graph->request()->getMethod())->toBe('DELETE')
        ->and((string) $graph->request()->getUri())->toBe(GROUP_URL)
        ->and((string) $graph->request()->getBody())->toBe('');
});

it('gets and resets the invite link', function (): void {
    [$client, $graph] = fakeGraph([
        graphJson(['messaging_product' => 'whatsapp', 'invite_link' => 'https://chat.whatsapp.com/Kx8RmU2pLq4']),
        graphJson(['messaging_product' => 'whatsapp', 'invite_link' => 'https://chat.whatsapp.com/Zq1Ab9Yt3Wd']),
    ]);

    expect($client->groups()->inviteLink(GROUP_ID))->toBe('https://chat.whatsapp.com/Kx8RmU2pLq4')
        ->and($client->groups()->resetInviteLink(GROUP_ID))->toBe('https://chat.whatsapp.com/Zq1Ab9Yt3Wd')
        ->and($graph->request(0)->getMethod())->toBe('GET')
        ->and((string) $graph->request(1)->getUri())->toBe(GROUP_URL.'/invite_link')
        ->and($graph->body(1))->toBe(['messaging_product' => 'whatsapp']);
});

it('refuses invite links that are not WhatsApp\'s', function (): void {
    [$client] = fakeGraph([graphJson(['invite_link' => 'https://example.com/join'])]);

    $client->groups()->inviteLink(GROUP_ID);
})->throws(UnexpectedResponse::class, 'no invite link');

it('removes participants by phone number when known, otherwise by BSUID', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true])]);

    $client->groups()->removeParticipants(
        GROUP_ID,
        '+1 786 534 7866',
        'US.13491208655302741918',
        Bsuid::from('US.10492817365520194823'),
        new User('16505551234', Bsuid::from('US.17733920018273645512')),
        User::withBsuid('US.ENT.11815799212886844830'),
    );

    expect($graph->request()->getMethod())->toBe('DELETE')
        ->and((string) $graph->request()->getUri())->toBe(GROUP_URL.'/participants')
        ->and($graph->body())->toBe(['messaging_product' => 'whatsapp', 'participants' => [
            ['user' => '17865347866'],
            ['user_id' => 'US.13491208655302741918'],
            ['user_id' => 'US.10492817365520194823'],
            ['user' => '16505551234'],
            ['user_id' => 'US.ENT.11815799212886844830'],
        ]]);
});

it('lists open join requests', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'data' => [
            ['join_request_id' => 'MTY0NjcwNDM1OTU6MTIwMzYzNDA0Njk0MjMzODIw', 'wa_id' => '16505551234', 'user_id' => 'US.13491208655302741918', 'creation_timestamp' => '1755548877'],
            ['join_request_id' => 'MTY0NjcwNDM1OTU6OTk5', 'user_id' => 'US.10492817365520194823', 'username' => 'realsheenanelson', 'creation_timestamp' => 1755548900],
        ],
        'paging' => ['cursors' => ['before' => 'b', 'after' => 'a']],
    ])]);

    $page = $client->groups()->joinRequests(GROUP_ID, after: 'x');

    expect((string) $graph->request()->getUri())->toBe(GROUP_URL.'/join_requests?after=x')
        ->and($page->items)->toHaveCount(2)
        ->and($page->items[0]->id)->toBe('MTY0NjcwNDM1OTU6MTIwMzYzNDA0Njk0MjMzODIw')
        ->and($page->items[0]->user?->phone)->toBe('16505551234')
        ->and($page->items[0]->createdAt?->getTimestamp())->toBe(1755548877)
        ->and($page->items[1]->user?->username)->toBe('realsheenanelson')
        ->and($page->hasMore)->toBeFalse();
});

it('approves join requests and reports those that failed', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'messaging_product' => 'whatsapp',
        'approved_join_requests' => ['MTY0'],
        'failed_join_requests' => [[
            'join_request_id' => 'OTk5',
            'errors' => [['code' => 131203, 'message' => '(#131203) Recipient has not accepted our new Terms of Service and Privacy Policy.', 'title' => 'Unable to add participant to group', 'error_data' => ['details' => 'Recipient has not accepted our new Terms of Service and Privacy Policy.']]],
        ]],
    ])]);

    $result = $client->groups()->approveJoinRequests(GROUP_ID, 'MTY0', 'OTk5');

    expect($graph->request()->getMethod())->toBe('POST')
        ->and($graph->body())->toBe(['messaging_product' => 'whatsapp', 'join_requests' => ['MTY0', 'OTk5']])
        ->and($result->succeeded)->toBe(['MTY0'])
        ->and($result->failed['OTk5'][0]->code)->toBe(131203)
        ->and($result->isComplete())->toBeFalse();
});

it('rejects join requests', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['messaging_product' => 'whatsapp', 'rejected_join_requests' => ['MTY0']])]);

    $result = $client->groups()->rejectJoinRequests(GROUP_ID, 'MTY0');

    expect($graph->request()->getMethod())->toBe('DELETE')
        ->and($graph->body())->toBe(['messaging_product' => 'whatsapp', 'join_requests' => ['MTY0']])
        ->and($result->succeeded)->toBe(['MTY0'])
        ->and($result->isComplete())->toBeTrue();
});

it('pins and unpins group messages', function (): void {
    $pin = Pin::to(Group::id(GROUP_ID))->pin('wamid.HBgLM', days: 4)->toArray();
    $unpin = Pin::to(Group::id(GROUP_ID))->unpin('wamid.HBgLM')->toArray();

    expect($pin)->toBe([
        'messaging_product' => 'whatsapp',
        'recipient_type' => 'group',
        'to' => GROUP_ID,
        'type' => 'pin',
        'pin' => ['type' => 'pin', 'message_id' => 'wamid.HBgLM', 'expiration_days' => 4],
    ])
        ->and($unpin['pin'])->toBe(['type' => 'unpin', 'message_id' => 'wamid.HBgLM']);
});

it('refuses pins WhatsApp would reject', function (Closure $build, string $message): void {
    expect(fn () => $build()->toArray())->toThrow(InvalidMessage::class, $message);
})->with([
    'to a person' => [fn (): Pin => Pin::to('16505551234')->pin('wamid.X', 1), 'can only be sent to a group'],
    'no message' => [fn (): Pin => Pin::to(Group::id(GROUP_ID)), 'needs a message ID to pin or unpin'],
    'too long' => [fn (): Pin => Pin::to(Group::id(GROUP_ID))->pin('wamid.X', 31), 'between 1 and 30 days, not 31'],
    'too short' => [fn (): Pin => Pin::to(Group::id(GROUP_ID))->pin('wamid.X', 0), 'between 1 and 30 days, not 0'],
]);

it('sends group invite templates with the group ID as a parameter', function (): void {
    $body = Template::to('16505551234')->name('group_invite', 'en')
        ->body([Parameter::group(GROUP_ID), Parameter::text('Spa members')])
        ->toArray();

    expect($body['template']['components'][0]['parameters'])->toBe([
        ['type' => 'group_id', 'group_id' => GROUP_ID],
        ['type' => 'text', 'text' => 'Spa members'],
    ]);
});

<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Groups\JoinApprovalMode;
use KeruStudio\WhatsAppCloudApi\Responses\Username\UsernameStatus;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\GroupCreated;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\GroupDeleted;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\GroupEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\GroupSettingsUpdated;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\GroupSuspensionChanged;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\JoinRequestUpdated;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\ParticipantsJoined;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\ParticipantsRemoved;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\UnknownGroupEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Webhook;

const EVENT_GROUP_ID = 'Y2FwaV9ncm91cDoxNzA1NTU1MDEzOToxMjAzNjM0MDQ2OTQyMzM4MjAZD';

function firstGroupEvent(string $fixture): GroupEvent
{
    return parsedWebhook($fixture)->groupEvents()[0];
}

it('parses each group event into its class', function (string $fixture, string $class): void {
    expect(firstGroupEvent($fixture))->toBeInstanceOf($class);
})->with([
    ['group-created-from-template', GroupCreated::class],
    ['group-create-failed-from-template', GroupCreated::class],
    ['group-deleted-from-template', GroupDeleted::class],
    ['group-participants-joined-from-template', ParticipantsJoined::class],
    ['group-join-request-from-template', JoinRequestUpdated::class],
    ['group-join-request-revoked-from-template', JoinRequestUpdated::class],
    ['group-participants-removed-partially-from-template', ParticipantsRemoved::class],
    ['group-participant-left-from-template', ParticipantsRemoved::class],
    ['group-settings-partial-from-template', GroupSettingsUpdated::class],
    ['group-suspended-from-template', GroupSuspensionChanged::class],
    ['group-suspension-cleared-from-template', GroupSuspensionChanged::class],
]);

it('reads a created group with its invite link, matched by request ID', function (): void {
    $event = firstGroupEvent('group-created-from-template');

    assert($event instanceof GroupCreated);

    expect($event->failed())->toBeFalse()
        ->and($event->group?->id)->toBe(EVENT_GROUP_ID)
        ->and($event->requestId)->toBe('7fe3d1a2b94c')
        ->and($event->inviteLink)->toBe('https://chat.whatsapp.com/Kx8RmU2pLq4')
        ->and($event->subject)->toBe('Spa members')
        ->and($event->joinApprovalMode)->toBe(JoinApprovalMode::ApprovalRequired)
        ->and($event->at?->getTimestamp())->toBe(1755548877)
        ->and($event->type)->toBe('group_create');
});

it('reads a failed creation', function (): void {
    $event = firstGroupEvent('group-create-failed-from-template');

    assert($event instanceof GroupCreated);

    expect($event->failed())->toBeTrue()
        ->and($event->group)->toBeNull()
        ->and($event->inviteLink)->toBeNull()
        ->and($event->description)->toBe('Offers for members')
        ->and($event->errors[0]->details)->toBe('Group creation failed');
});

it('reads who joined, by phone number, BSUID and username', function (): void {
    $event = firstGroupEvent('group-participants-joined-from-template');

    assert($event instanceof ParticipantsJoined);

    expect($event->reason)->toBe('invite_link')
        ->and($event->participants)->toHaveCount(2)
        ->and($event->participants[0]->phone)->toBe('16505551234')
        ->and($event->participants[1]->phone)->toBeNull()
        ->and($event->participants[1]->username)->toBe('realsheenanelson')
        ->and($event->participants[1]->parentUserId?->value)->toBe('US.ENT.11815799212886844830');
});

it('reads join requests and their withdrawal', function (): void {
    $created = firstGroupEvent('group-join-request-from-template');
    $revoked = firstGroupEvent('group-join-request-revoked-from-template');

    assert($created instanceof JoinRequestUpdated && $revoked instanceof JoinRequestUpdated);

    expect($created->isWithdrawn())->toBeFalse()
        ->and($created->joinRequestId)->toBe('MTY0NjcwNDM1OTU6MTIwMzYzNDA0Njk0MjMzODIw')
        ->and($created->user?->username)->toBe('realsheenanelson')
        ->and($created->reason)->toBe('invite_link')
        ->and($revoked->isWithdrawn())->toBeTrue()
        ->and($revoked->user?->phone)->toBe('16505551234');
});

it('reads removals that partly failed', function (): void {
    $event = firstGroupEvent('group-participants-removed-partially-from-template');

    assert($event instanceof ParticipantsRemoved);

    expect($event->participantLeft())->toBeFalse()
        ->and($event->initiatedBy)->toBe(ParticipantsRemoved::INITIATED_BY_BUSINESS)
        ->and($event->removed)->toHaveCount(2)
        ->and($event->removed[0]->phone)->toBe('16505551234')
        ->and($event->removed[1]->userId?->value)->toBe('US.10492817365520194823')
        ->and($event->failed[0]->input)->toBe('14155559876')
        ->and($event->failed[0]->user?->userId?->value)->toBe('US.17733920018273645512')
        ->and($event->failed[0]->errors[0]->code)->toBe(131203)
        ->and($event->failed())->toBeTrue();
});

it('knows when a participant left on their own', function (): void {
    $event = firstGroupEvent('group-participant-left-from-template');

    assert($event instanceof ParticipantsRemoved);

    expect($event->participantLeft())->toBeTrue()
        ->and($event->requestId)->toBeNull()
        ->and($event->removed[0]->userId?->value)->toBe('US.13491208655302741918');
});

it('reads each setting change on its own', function (): void {
    $event = firstGroupEvent('group-settings-partial-from-template');

    assert($event instanceof GroupSettingsUpdated);

    expect($event->picture?->successful)->toBeTrue()
        ->and($event->picture?->mimeType)->toBe('image/jpeg')
        ->and($event->picture?->sha256)->toStartWith('c3ab8ff1')
        ->and($event->subject?->successful)->toBeFalse()
        ->and($event->subject?->text)->toBe('Spa members')
        ->and($event->subject?->errors[0]->details)->toBe('Subject is too long')
        ->and($event->description)->toBeNull()
        ->and($event->failed())->toBeTrue();
});

it('reads suspensions and their end', function (): void {
    $suspended = firstGroupEvent('group-suspended-from-template');
    $cleared = firstGroupEvent('group-suspension-cleared-from-template');

    assert($suspended instanceof GroupSuspensionChanged && $cleared instanceof GroupSuspensionChanged);

    expect($suspended->isSuspended())->toBeTrue()
        ->and($cleared->isSuspended())->toBeFalse()
        ->and($cleared->group?->id)->toBe(EVENT_GROUP_ID);
});

it('keeps group events it does not model, and skips those without a type', function (): void {
    $notification = Webhook::parse(json_encode(['object' => 'whatsapp_business_account', 'entry' => [['id' => '1', 'changes' => [[
        'field' => 'group_status_update',
        'value' => ['groups' => [['type' => 'group_archived', 'group_id' => EVENT_GROUP_ID], ['group_id' => EVENT_GROUP_ID]]],
    ]]]]], JSON_THROW_ON_ERROR));

    expect($notification->groupEvents())->toHaveCount(1)
        ->and($notification->groupEvents()[0])->toBeInstanceOf(UnknownGroupEvent::class)
        ->and($notification->groupEvents()[0]->raw['type'])->toBe('group_archived')
        ->and($notification->changes()[0]->groups()?->metadata->phoneNumberId)->toBeNull();
});

it('reads business username updates and revocations', function (): void {
    $revoked = parsedWebhook('business-username-revoked-from-template')->usernameUpdates()[0];
    $deleted = parsedWebhook('business-username-deleted-from-template')->usernameUpdates()[0];

    expect($revoked->isRevoked())->toBeTrue()
        ->and($revoked->status())->toBe(UsernameStatus::Approved)
        ->and($revoked->username)->toBe('serenity.spa_42')
        ->and($revoked->displayPhoneNumber)->toBe('15550783881')
        ->and($deleted->isRevoked())->toBeFalse()
        ->and($deleted->status())->toBe(UsernameStatus::Deleted)
        ->and($deleted->username)->toBeNull();
});

it('gives each change its parsed value through one accessor per kind', function (): void {
    $change = parsedWebhook('group-created-from-template')->changes()[0];

    expect($change->groups())->not->toBeNull()
        ->and($change->messages())->toBeNull()
        ->and($change->usernameUpdate())->toBeNull()
        ->and(parsedWebhook('text-2')->changes()[0]->messages())->not->toBeNull();
});

<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidIdentifier;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\OutsideCustomerServiceWindow;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnsupportedInGroups;
use KeruStudio\WhatsAppCloudApi\Groups\JoinApprovalMode;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Messages\Image;
use KeruStudio\WhatsAppCloudApi\Messages\Interactive\ReplyButtons;
use KeruStudio\WhatsAppCloudApi\Messages\Text;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\GroupCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\GroupInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Media\DownloadedMedia;
use KeruStudio\WhatsAppCloudApi\Responses\Media\MediaInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Messages\SendResponse;
use KeruStudio\WhatsAppCloudApi\Testing\ClientFake;
use KeruStudio\WhatsAppCloudApi\Testing\MemoryStream;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ReceivedMedia;
use PHPUnit\Framework\AssertionFailedError;

it('records sent messages and answers like the API', function (): void {
    $whatsapp = new ClientFake;

    $first = $whatsapp->messages()->send(Text::to('+256 700 000001')->body('Your booking is confirmed'));
    $second = $whatsapp->messages()->send(Text::to('US.13491208655302741918')->body('See you at 3pm'));

    expect($first->messageId)->toBe('wamid.fake.1')
        ->and($first->waId)->toBe('256700000001')
        ->and($second->messageId)->toBe('wamid.fake.2')
        ->and($second->userId?->value)->toBe('US.13491208655302741918')
        ->and($whatsapp->sent())->toHaveCount(2);

    $whatsapp->assertSent(Text::class);
    $whatsapp->assertSent(Text::class, fn (Text $message): bool => str_contains($message->getBody(), '3pm'));
    $whatsapp->assertSentTimes(Text::class, 2);
    $whatsapp->assertNotSent(Image::class);
    $whatsapp->assertSentTo('256700000001', Text::class);
    $whatsapp->assertSentTo(User::withBsuid('US.13491208655302741918'));
});

it('refuses messages WhatsApp would refuse, before recording them', function (): void {
    $whatsapp = new ClientFake;

    expect(fn (): SendResponse => $whatsapp->messages()->send(Text::make()->body('No recipient')))->toThrow(InvalidMessage::class)
        ->and(fn (): SendResponse => $whatsapp->messages()->send(
            ReplyButtons::to(Group::id('Y2FwaV9ncm91cDox'))->body('Pick one')->button('a', 'A'),
        ))->toThrow(UnsupportedInGroups::class);

    $whatsapp->assertNothingSent();
});

it('fails the next request on demand', function (): void {
    $whatsapp = (new ClientFake)->failNextWith(GraphException::from(['message' => 'Re-engagement message', 'code' => 131047], 400));

    expect(fn (): SendResponse => $whatsapp->messages()->send(Text::to('256700000001')->body('Hi')))->toThrow(OutsideCustomerServiceWindow::class)
        ->and($whatsapp->messages()->send(Text::to('256700000001')->body('Hi'))->messageId)->toBe('wamid.fake.1');
});

it('records messages marked as read', function (): void {
    $whatsapp = new ClientFake;

    $whatsapp->messages()->markAsRead('wamid.in.1', showTyping: true);

    $whatsapp->assertMarkedAsRead('wamid.in.1');
    $whatsapp->assertMarkedAsRead('wamid.in.1', withTyping: true);

    expect(fn () => $whatsapp->assertMarkedAsRead('wamid.in.1', withTyping: false))->toThrow(AssertionFailedError::class)
        ->and(fn () => $whatsapp->assertMarkedAsRead('wamid.in.2'))->toThrow(AssertionFailedError::class, 'was not marked as read');
});

it('fails assertions with a message that says what is missing', function (Closure $assertion, string $message): void {
    $whatsapp = new ClientFake;
    $whatsapp->messages()->send(Text::to('256700000001')->body('Hi'));

    expect(fn () => $assertion($whatsapp))->toThrow(AssertionFailedError::class, $message);
})->with([
    'not sent' => [fn (ClientFake $fake) => $fake->assertSent(Image::class), 'No matching ['.Image::class.'] message was sent.'],
    'sent' => [fn (ClientFake $fake) => $fake->assertNotSent(Text::class), 'A matching ['.Text::class.'] message was sent.'],
    'nothing sent' => [fn (ClientFake $fake) => $fake->assertNothingSent(), '1 messages were sent.'],
    'times' => [fn (ClientFake $fake) => $fake->assertSentTimes(Text::class, 2), 'was sent 1 times instead of 2.'],
    'recipient' => [fn (ClientFake $fake) => $fake->assertSentTo('256700000002'), 'was sent to [256700000002].'],
    'upload' => [fn (ClientFake $fake) => $fake->assertUploaded(), 'No matching media was uploaded.'],
]);

it('keeps uploaded media so it can be looked up, downloaded and deleted', function (): void {
    $whatsapp = new ClientFake;

    $media = $whatsapp->media()->upload(MediaFile::fromContents('%PDF-1.7', 'invoice.pdf'));
    $info = $whatsapp->media()->retrieve($media->id);

    expect($info->mimeType)->toBe('application/pdf')
        ->and($info->fileSize)->toBe(8)
        ->and($whatsapp->media()->download($info)->contents())->toBe('%PDF-1.7')
        ->and($whatsapp->media()->download($info->url)->contents())->toBe('%PDF-1.7')
        ->and($whatsapp->media()->download($info->url.'&ext=1717082407')->contents())->toBe('%PDF-1.7')
        ->and($whatsapp->media()->download($media->id)->contents())->toBe('%PDF-1.7');

    $whatsapp->assertUploaded(fn (MediaFile $file): bool => $file->filename === 'invoice.pdf');
    $whatsapp->media()->delete($media->id);

    expect($whatsapp->media()->deleted())->toBe([$media->id])
        ->and(fn (): MediaInfo => $whatsapp->media()->retrieve($media->id))->toThrow(GraphException::class, 'does not exist');
});

it('serves media users sent, as received by webhook', function (): void {
    $whatsapp = (new ClientFake)->withMedia('1003383421387256', 'voice-note', 'audio/ogg');

    $download = $whatsapp->media()->download('1003383421387256');

    expect($download->contents())->toBe('voice-note')
        ->and($download->mimeType)->toBe('audio/ogg')
        ->and($whatsapp->media()->download(new ReceivedMedia('1003383421387256', null, 'audio/ogg', null, null))->contents())->toBe('voice-note')
        ->and(fn (): DownloadedMedia => $whatsapp->media()->download('unknown'))->toThrow(GraphException::class);
});

it('reads its in-memory stream like any PSR-7 stream', function (): void {
    $stream = new MemoryStream('abcdef');

    expect($stream->read(2))->toBe('ab')
        ->and($stream->tell())->toBe(2)
        ->and($stream->getContents())->toBe('cdef')
        ->and($stream->eof())->toBeTrue();

    $stream->seek(-2, SEEK_END);

    expect($stream->read(10))->toBe('ef')
        ->and($stream->getSize())->toBe(6)
        ->and((string) $stream)->toBe('abcdef')
        ->and($stream->isWritable())->toBeFalse()
        ->and(fn (): int => $stream->write('x'))->toThrow(RuntimeException::class)
        ->and(fn () => $stream->seek(-1))->toThrow(RuntimeException::class);
});

it('keeps groups in memory, created at once', function (): void {
    $whatsapp = new ClientFake;
    $groups = $whatsapp->groups();

    $creation = $groups->create('Spa members', joinApprovalMode: JoinApprovalMode::ApprovalRequired);
    $groupId = 'fake-group-1';
    $link = $groups->inviteLink($groupId);

    $groups->addParticipant($groupId, User::withPhone('16505551234'));
    $groups->addParticipant($groupId, User::withBsuid('US.13491208655302741918'));
    $requestId = $groups->addJoinRequest($groupId, User::withPhone('14155559876'));
    $groups->update($groupId, subject: 'Spa VIPs');

    expect($creation->requestId)->toBe('fake-request-1')
        ->and($groups->list()->items[0]->subject)->toBe('Spa VIPs')
        ->and($groups->retrieve($groupId)->participantCount)->toBe(2)
        ->and($groups->joinRequests($groupId)->items[0]->id)->toBe($requestId)
        ->and($groups->resetInviteLink($groupId))->not->toBe($link);

    $result = $groups->approveJoinRequests($groupId, $requestId, 'unknown');
    $groups->removeParticipants($groupId, 'US.13491208655302741918', '16505551234');

    expect($result->succeeded)->toBe([$requestId])
        ->and($result->failed)->toHaveKey('unknown')
        ->and($groups->retrieve($groupId)->participants)->toHaveCount(1)
        ->and($groups->retrieve($groupId)->participants[0]->phone)->toBe('14155559876');

    $groups->delete($groupId);

    expect(fn (): GroupInfo => $groups->retrieve($groupId))->toThrow(GraphException::class, 'does not exist')
        ->and(fn (): GroupCreation => $groups->create(''))->toThrow(InvalidRequest::class);
});

it('keeps the blocklist, username and contact book in memory', function (): void {
    $whatsapp = new ClientFake;

    $whatsapp->blockedUsers()->block('+1 650 555 1234', 'US.13491208655302741918');
    $whatsapp->assertBlocked('16505551234');
    $whatsapp->assertBlocked(Bsuid::from('US.13491208655302741918'));

    $whatsapp->blockedUsers()->unblock('16505551234');
    $whatsapp->assertNotBlocked('16505551234');

    expect($whatsapp->blockedUsers()->list()->items)->toHaveCount(1)
        ->and(fn () => $whatsapp->assertBlocked('16505551234'))->toThrow(AssertionFailedError::class, 'not blocked');

    expect($whatsapp->username()->current()->hasUsername())->toBeFalse()
        ->and($whatsapp->username()->request('serenity.spa')->username)->toBe('serenity.spa')
        ->and($whatsapp->username()->delete())->toBeTrue()
        ->and($whatsapp->username()->delete())->toBeFalse();

    $whatsapp->contactBook()->add('US.13491208655302741918');

    expect($whatsapp->contactBook()->has('US.13491208655302741918'))->toBeTrue()
        ->and($whatsapp->contactBook()->delete('US.13491208655302741918'))->toBeTrue()
        ->and($whatsapp->contactBook()->has('US.13491208655302741918'))->toBeFalse()
        ->and(fn (): bool => $whatsapp->contactBook()->has('US.ENT.11815799212886844830'))->toThrow(InvalidIdentifier::class);
});

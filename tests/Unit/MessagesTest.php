<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnsupportedInGroups;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Media\Media;
use KeruStudio\WhatsAppCloudApi\Messages\Audio;
use KeruStudio\WhatsAppCloudApi\Messages\Document;
use KeruStudio\WhatsAppCloudApi\Messages\Image;
use KeruStudio\WhatsAppCloudApi\Messages\Location;
use KeruStudio\WhatsAppCloudApi\Messages\Message;
use KeruStudio\WhatsAppCloudApi\Messages\Reaction;
use KeruStudio\WhatsAppCloudApi\Messages\Sticker;
use KeruStudio\WhatsAppCloudApi\Messages\Text;
use KeruStudio\WhatsAppCloudApi\Messages\Video;

it('builds the request body for each message type', function (Message $message, string $type, array $content): void {
    expect($message->toArray())->toBe([
        'messaging_product' => 'whatsapp',
        'recipient_type' => 'individual',
        'to' => '16505551234',
        'type' => $type,
        $type => $content,
    ]);
})->with([
    'text' => [Text::to('16505551234')->body('Hello'), 'text', ['body' => 'Hello']],
    'text with preview' => [Text::to('16505551234')->body('https://meta.com')->withLinkPreview(), 'text', ['body' => 'https://meta.com', 'preview_url' => true]],
    'image by id' => [Image::to('16505551234')->media('1013859600285441')->caption('Succulent'), 'image', ['id' => '1013859600285441', 'caption' => 'Succulent']],
    'image by url' => [Image::to('16505551234')->media('https://example.com/a.jpg'), 'image', ['link' => 'https://example.com/a.jpg']],
    'video' => [Video::to('16505551234')->media(Media::id('42'))->caption('Eclipse'), 'video', ['id' => '42', 'caption' => 'Eclipse']],
    'document' => [Document::to('16505551234')->media('42')->filename('invoice.pdf')->caption('Invoice'), 'document', ['id' => '42', 'caption' => 'Invoice', 'filename' => 'invoice.pdf']],
    'voice note' => [Audio::to('16505551234')->media('42')->asVoiceMessage(), 'audio', ['id' => '42', 'voice' => true]],
    'audio' => [Audio::to('16505551234')->media('42'), 'audio', ['id' => '42']],
    'sticker' => [Sticker::to('16505551234')->media('42'), 'sticker', ['id' => '42']],
    'reaction' => [Reaction::to('16505551234')->react('wamid.X', '😀'), 'reaction', ['message_id' => 'wamid.X', 'emoji' => '😀']],
    'reaction removal' => [Reaction::to('16505551234')->remove('wamid.X'), 'reaction', ['message_id' => 'wamid.X', 'emoji' => '']],
    'location' => [Location::to('16505551234')->at(0.3476, 32.5825)->name('Kampala'), 'location', ['latitude' => 0.3476, 'longitude' => 32.5825, 'name' => 'Kampala']],
]);

it('removes a reaction only when asked to, not on an empty emoji', function (): void {
    expect(fn (): Reaction => Reaction::to('16505551234')->react('wamid.X', ''))->toThrow(InvalidMessage::class, 'emoji');
});

it('replies in context', function (): void {
    expect(Text::to('16505551234')->body('Yes')->replyTo('wamid.X')->toArray())->toMatchArray(['context' => ['message_id' => 'wamid.X']]);
});

it('never changes a message it was built from', function (): void {
    $draft = Text::make()->body('Hello');
    $draft->withRecipient('16505551234');

    expect($draft->recipient())->toBeNull();
});

it('refuses incomplete or invalid messages', function (Closure $build): void {
    $build();
})->with([
    'no recipient' => [fn (): array => Text::make()->body('Hi')->toArray()],
    'no body' => [fn (): array => Text::to('16505551234')->toArray()],
    'body too long' => [fn (): Text => Text::make()->body(str_repeat('a', 4097))],
    'caption too long' => [fn (): Image => Image::make()->caption(str_repeat('a', 1025))],
    'no media' => [fn (): array => Image::to('16505551234')->toArray()],
    'ftp url' => [fn (): Media => Media::url('ftp://example.com/a.jpg')],
    'no coordinates' => [fn (): array => Location::to('16505551234')->toArray()],
    'impossible coordinates' => [fn (): Location => Location::make()->at(91, 0)],
    'coordinates that are not numbers' => [fn (): Location => Location::make()->at(NAN, 0)],
])->throws(InvalidMessage::class);

it('sends a message and reads the response', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'messaging_product' => 'whatsapp',
        'contacts' => [['input' => 'US.13491208655302741918', 'user_id' => 'US.13491208655302741918', 'parent_user_id' => 'US.ENT.11815799212886844830']],
        'messages' => [['id' => 'wamid.ABC', 'message_status' => 'held_for_quality_assessment']],
    ])]);

    $response = $client->messages()->send(Text::to('US.13491208655302741918')->body('Hi'));

    expect($graph->body())->toMatchArray(['recipient' => 'US.13491208655302741918'])
        ->and($graph->body())->not->toHaveKey('to')
        ->and($response->messageId)->toBe('wamid.ABC')
        ->and($response->waId)->toBeNull()
        ->and($response->userId?->value)->toBe('US.13491208655302741918')
        ->and($response->parentUserId?->value)->toBe('US.ENT.11815799212886844830')
        ->and($response->isPaced())->toBeTrue();
});

it('sends text and media to groups', function (): void {
    [$client, $graph] = fakeGraph([graphJson(sentMessage()), graphJson(sentMessage())]);
    $group = Group::id('Y2FwaV9ncm91cDox');

    $client->messages()->send(Text::to($group)->body('Hello team'));
    $client->messages()->send(Image::to($group)->media('42'));

    expect($graph->body())->toMatchArray(['recipient_type' => 'group', 'to' => 'Y2FwaV9ncm91cDox'])
        ->and($graph->body(1)['type'])->toBe('image');
});

it('refuses messages groups do not accept before making a request', function (Message $message): void {
    [$client, $graph] = fakeGraph([]);

    expect(fn () => $client->messages()->send($message->withRecipient(Group::id('Y2FwaV9ncm91cDox'))))->toThrow(UnsupportedInGroups::class)
        ->and($graph->history)->toBeEmpty();
})->with([
    'reaction' => [Reaction::make()->react('wamid.X', '👍')],
    'location' => [Location::make()->at(0.3, 32.5)],
    'sticker' => [Sticker::make()->media('42')],
]);

it('marks messages as read, with a typing indicator when asked', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true]), graphJson(['success' => true])]);

    $client->messages()->markAsRead('wamid.X');
    $client->messages()->markAsRead('wamid.Y', showTyping: true);

    expect($graph->body())->toBe(['messaging_product' => 'whatsapp', 'status' => 'read', 'message_id' => 'wamid.X'])
        ->and($graph->body(1))->toBe(['messaging_product' => 'whatsapp', 'status' => 'read', 'message_id' => 'wamid.Y', 'typing_indicator' => ['type' => 'text']]);
});

it('treats a success without a message ID as unexpected', function (): void {
    [$client] = fakeGraph([graphJson(['messaging_product' => 'whatsapp', 'messages' => []])]);

    expect(fn () => $client->messages()->send(Text::to('16505551234')->body('Hi')))
        ->toThrow(UnexpectedResponse::class, 'no message ID');
});

it('only reports pacing when Meta holds the message', function (): void {
    [$client] = fakeGraph([graphJson([...sentMessage(), 'messages' => [['id' => 'wamid.A', 'message_status' => 'accepted']]])]);

    expect($client->messages()->send(Text::to('16505551234')->body('Hi'))->isPaced())->toBeFalse();
});

<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\OutsideCustomerServiceWindow;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\AudioMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ButtonMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ButtonReply;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ContactsMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\DocumentMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\EditMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\FlowReply;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ImageMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ListReply;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\LocationMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\OrderMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ReactionMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\RevokeMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\StickerMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\SystemMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\TextMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\UnknownMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\UnsupportedMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\VideoMessage;

/**
 * The first message object of a fixture, as Meta sent it.
 *
 * @return array<string, mixed>
 */
function rawMessage(string $name): array
{
    return json_decode(webhookFixture($name), true)['entry'][0]['changes'][0]['value']['messages'][0];
}

it('parses each message type into its class', function (string $fixture, string $class): void {
    expect(firstMessage($fixture))->toBeInstanceOf($class);
})->with([
    ['text-2', TextMessage::class],
    ['image', ImageMessage::class],
    ['video', VideoMessage::class],
    ['audio', AudioMessage::class],
    ['document', DocumentMessage::class],
    ['sticker', StickerMessage::class],
    ['location', LocationMessage::class],
    ['reaction', ReactionMessage::class],
    ['button', ButtonMessage::class],
    ['interactive-button-reply', ButtonReply::class],
    ['interactive-list-reply', ListReply::class],
    ['interactive-nfm-reply-from-template', FlowReply::class],
    ['interactive-product', UnknownMessage::class],
    ['contacts', ContactsMessage::class],
    ['order', OrderMessage::class],
    ['edit', EditMessage::class],
    ['revoke', RevokeMessage::class],
    ['system-user-changed-number', SystemMessage::class],
    ['unsupported-edit', UnsupportedMessage::class],
]);

it('reads the envelope every message shares', function (): void {
    $message = firstMessage('text-2');
    $raw = rawMessage('text-2');

    expect($message->id)->toBe($raw['id'])
        ->and($message->sentAt?->getTimestamp())->toBe((int) $raw['timestamp'])
        ->and($message->sentAt?->getTimezone()->getName())->toBe('UTC')
        ->and($message->from?->phone)->toBe($raw['from'])
        ->and($message->from?->userId?->value)->toBe($raw['from_user_id'])
        ->and($message->from?->name)->toBe('Sheena Nelson')
        ->and($message->raw)->toBe($raw)
        ->and($message->isInGroup())->toBeFalse();
});

it('identifies users who hide their number by BSUID and username', function (): void {
    $from = firstMessage('text-3')->from;

    expect($from?->phone)->toBeNull()
        ->and($from?->userId?->value)->toBe('US.13491208655302741918')
        ->and($from?->username)->toBe('realsheenanelson')
        ->and($from?->name)->toBe('Sheena Nelson');
});

it('reads parent BSUIDs', function (): void {
    expect(firstMessage('text-6')->from?->parentUserId?->value)->toBe(rawMessage('text-6')['from_parent_user_id']);
});

it('knows group messages', function (): void {
    $message = firstMessage('text');

    expect($message->isInGroup())->toBeTrue()
        ->and($message->group?->id)->toBe(rawMessage('text')['group_id']);
});

it('says where a reply goes: the group, or else the sender', function (): void {
    $inGroup = firstMessage('text');
    $direct = firstMessage('interactive-list-reply');

    expect($inGroup->chat())->toBe($inGroup->group)
        ->and($direct->chat())->toBe($direct->from);
});

it('reads replies, forwards and ad referrals', function (): void {
    $reply = firstMessage('interactive-button-reply');
    $referred = firstMessage('text-5');
    $raw = rawMessage('text-5')['referral'];

    expect($reply->repliesTo())->toBe(rawMessage('interactive-button-reply')['context']['id'])
        ->and(firstMessage('text-4')->context)->not->toBeNull()
        ->and($referred->referral?->sourceId)->toBe($raw['source_id'])
        ->and($referred->referral?->clickId)->toBe($raw['ctwa_clid'] ?? null)
        ->and($referred->referral?->welcomeMessage)->toBe($raw['welcome_message']['text'] ?? null);
});

it('reads text, media and documents', function (): void {
    $image = firstMessage('image');
    $document = firstMessage('document');
    $audio = firstMessage('audio');
    $sticker = firstMessage('sticker');

    assert($image instanceof ImageMessage && $document instanceof DocumentMessage && $audio instanceof AudioMessage && $sticker instanceof StickerMessage);

    expect(firstMessage('text-2'))->toHaveProperty('body', rawMessage('text-2')['text']['body'])
        ->and($image->media->id)->toBe(rawMessage('image')['image']['id'])
        ->and($image->media->url)->toBe(rawMessage('image')['image']['url'])
        ->and($image->media->sha256)->toBe(rawMessage('image')['image']['sha256'])
        ->and($image->media->caption)->toBe(rawMessage('image')['image']['caption'] ?? null)
        ->and($document->filename)->toBe(rawMessage('document')['document']['filename'])
        ->and($audio->voice)->toBe(rawMessage('audio')['audio']['voice'] ?? false)
        ->and($sticker->animated)->toBe(rawMessage('sticker')['sticker']['animated']);
});

it('reads locations', function (): void {
    $location = firstMessage('location');
    $raw = rawMessage('location')['location'];

    assert($location instanceof LocationMessage);

    expect($location->latitude)->toBe((float) $raw['latitude'])
        ->and($location->longitude)->toBe((float) $raw['longitude'])
        ->and($location->name)->toBe($raw['name'] ?? null)
        ->and($location->address)->toBe($raw['address'] ?? null);
});

it('reads reactions and their removal', function (): void {
    $reactions = [firstMessage('reaction'), firstMessage('reaction-2')];

    assert($reactions[0] instanceof ReactionMessage && $reactions[1] instanceof ReactionMessage);

    $removed = $reactions[0]->isRemoval() ? $reactions[0] : $reactions[1];
    $added = $reactions[0]->isRemoval() ? $reactions[1] : $reactions[0];

    expect($added->emoji)->not->toBeNull()
        ->and($removed->emoji)->toBeNull()
        ->and($added->messageId)->toStartWith('wamid.');
});

it('reads button and list replies', function (): void {
    $button = firstMessage('interactive-button-reply');
    $list = firstMessage('interactive-list-reply');
    $template = firstMessage('button');

    assert($button instanceof ButtonReply && $list instanceof ListReply && $template instanceof ButtonMessage);

    expect($button->buttonId)->toBe(rawMessage('interactive-button-reply')['interactive']['button_reply']['id'])
        ->and($list->rowId)->toBe(rawMessage('interactive-list-reply')['interactive']['list_reply']['id'])
        ->and($list->description)->toBe(rawMessage('interactive-list-reply')['interactive']['list_reply']['description'] ?? null)
        ->and($template->payload)->toBe(rawMessage('button')['button']['payload']);
});

it('reads completed flows', function (): void {
    $reply = firstMessage('interactive-nfm-reply-from-template');

    assert($reply instanceof FlowReply);

    expect($reply->isFlow())->toBeTrue()
        ->and($reply->flowToken())->toBe('booking-5531')
        ->and($reply->response)->toBe(['flow_token' => 'booking-5531', 'service' => 'deep_tissue', 'minutes' => 60]);
});

it('reads shared contacts', function (): void {
    $message = firstMessage('contacts');
    $raw = rawMessage('contacts')['contacts'][0];

    assert($message instanceof ContactsMessage);

    expect($message->contacts[0]->formattedName)->toBe($raw['name']['formatted_name'])
        ->and($message->contacts[0]->whatsAppNumber())->toBe($raw['phones'][0]['wa_id'] ?? null);
});

it('reads orders', function (): void {
    $order = firstMessage('order');
    $raw = rawMessage('order')['order'];

    assert($order instanceof OrderMessage);

    expect($order->catalogId)->toBe($raw['catalog_id'])
        ->and($order->items)->toHaveCount(count($raw['product_items']))
        ->and($order->items[0]['productRetailerId'])->toBe($raw['product_items'][0]['product_retailer_id'])
        ->and($order->items[0]['quantity'])->toBe($raw['product_items'][0]['quantity']);
});

it('reads edits as the new content of the original message', function (): void {
    $edit = firstMessage('edit');
    $raw = rawMessage('edit')['edit'];

    assert($edit instanceof EditMessage);

    expect($edit->originalMessageId)->toBe($raw['original_message_id'])
        ->and($edit->edited->id)->toBe($raw['original_message_id'])
        ->and($edit->edited->type())->toBe($raw['message']['type'])
        ->and($edit->edited->from)->toEqual($edit->from);
});

it('reads deletions', function (): void {
    expect(firstMessage('revoke'))->toHaveProperty('originalMessageId', rawMessage('revoke')['revoke']['original_message_id']);
});

it('reads number and BSUID changes', function (): void {
    $number = firstMessage('system-user-changed-number');
    $userId = firstMessage('system-user-changed-user-id');

    assert($number instanceof SystemMessage && $userId instanceof SystemMessage);

    expect($number->isNumberChange())->toBeTrue()
        ->and($number->newPhone)->toBe('12195555358')
        ->and($number->from?->phone)->toBe('16505551234')
        ->and($userId->isUserIdChange())->toBeTrue()
        ->and($userId->from)->toBeNull()
        ->and($userId->previousUserId?->value)->toBe('US.10230984751029384756')
        ->and($userId->userId?->value)->toBe('US.13491208655302741918')
        ->and($userId->previousParentUserId?->value)->toBe('US.ENT.918273645500112');
});

it('reads unsupported messages with their errors', function (): void {
    $message = firstMessage('unsupported-edit');

    assert($message instanceof UnsupportedMessage);

    expect($message->unsupportedType)->toBe('edit')
        ->and($message->errors[0]->code)->toBe(131051)
        ->and($message->errors[0]->details)->toBe('Message type is currently not supported.');
});

it('turns webhook errors into the exceptions the API throws', function (): void {
    $error = ReportedError::from(['code' => 131047, 'title' => 'Re-engagement message', 'error_data' => ['details' => 'More than 24 hours']]);

    expect($error->toException())->toBeInstanceOf(OutsideCustomerServiceWindow::class)
        ->and($error->toException()->details)->toBe('More than 24 hours');
});

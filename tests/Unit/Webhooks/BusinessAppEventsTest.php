<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Webhooks\AppStateSyncValue;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\EditMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ImageMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\RevokeMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\TextMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Notification;

it('reads messages the business sent from the app, apart from users\' messages', function (): void {
    $notification = parsedWebhook('smb-message-echoes-text');
    $echo = $notification->echoes()[0];

    expect($notification->messages())->toBe([])
        ->and($notification->updates())->toBe([$echo])
        ->and($notification->changes()[0]->phoneNumberId())->toBe('106540352242922')
        ->and($echo->message)->toBeInstanceOf(TextMessage::class)
        ->and($echo->message->from)->toBeNull()
        ->and($echo->to?->phone)->toBe('16505551234')
        ->and($echo->to?->userId?->value)->toBe('US.13491208655302741918')
        ->and($echo->dedupeKey())->toBe("echo:{$echo->message->id}:text");
});

it('reads edited and deleted echoes like users\' edits and deletions', function (): void {
    expect(parsedWebhook('smb-message-echoes-edit')->echoes()[0]->message)->toBeInstanceOf(EditMessage::class)
        ->and(parsedWebhook('smb-message-echoes-revoke')->echoes()[0]->message)->toBeInstanceOf(RevokeMessage::class);
});

it('reads a chunk of chat history, telling the business\'s messages from the user\'s', function (): void {
    $chunk = parsedWebhook('history-chunk')->historyChunks()[0];
    $thread = $chunk->threads[0];
    [$sent, $placeholder, $received] = $thread->messages;

    expect($chunk->phase)->toBe(0)
        ->and($chunk->chunkOrder)->toBe(1)
        ->and($chunk->progress)->toBe(55)
        ->and($chunk->isComplete())->toBeFalse()
        ->and($chunk->isDeclined())->toBeFalse()
        ->and($thread->user?->phone)->toBe('16505551234')
        ->and($chunk->threads)->toHaveCount(2)
        ->and($chunk->threads[1]->user?->phone)->toBe('12125557890')
        ->and($sent->fromBusiness)->toBeTrue()
        ->and($sent->message->from)->toBeNull()
        ->and($sent->user)->toBe($thread->user)
        ->and($sent->status)->toBe('READ')
        ->and($placeholder->isMediaPlaceholder())->toBeTrue()
        ->and($placeholder->status)->toBe('PLAYED')
        ->and($received->fromBusiness)->toBeFalse()
        ->and($received->message->from?->phone)->toBe('16505551234')
        ->and($received->isMediaPlaceholder())->toBeFalse();
});

it('reads a business that declined to share its history', function (): void {
    $chunk = parsedWebhook('history-declined-from-template')->historyChunks()[0];

    expect($chunk->isDeclined())->toBeTrue()
        ->and($chunk->errors[0]->code)->toBe(2593109)
        ->and($chunk->threads)->toBe([]);
});

it('reads the media of history placeholders, apart from users\' messages', function (): void {
    $notification = parsedWebhook('history-media');
    $media = $notification->historyMedia()[0];

    expect($notification->messages())->toBe([])
        ->and($media->message)->toBeInstanceOf(ImageMessage::class)
        ->and($media->fromBusiness)->toBeFalse()
        ->and($media->user?->phone)->toBe('16505551234')
        ->and($media->dedupeKey())->toBe("history:{$media->message->id}:image");
});

it('reads contacts synchronized from the app', function (): void {
    $contact = parsedWebhook('smb-app-state-sync')->contactSyncs()[0];
    $removed = AppStateSyncValue::from([
        'state_sync' => [
            ['type' => 'contact', 'contact' => ['phone_number' => '16505551234'], 'action' => 'remove', 'metadata' => ['timestamp' => '1739321024']],
            ['type' => 'label', 'action' => 'add'],
        ],
    ])->contacts;

    expect($contact->user?->name)->toBe('Pablo Morales')
        ->and($contact->user?->phone)->toBe('16505551234')
        ->and($contact->firstName)->toBe('Pablo')
        ->and($contact->isRemoval())->toBeFalse()
        ->and($contact->at?->getTimestamp())->toBe(1739321024)
        ->and($removed)->toHaveCount(1)
        ->and($removed[0]->isRemoval())->toBeTrue()
        ->and($removed[0]->user?->name)->toBeNull();
});

it('reads marketing preferences, with the user\'s profile from contacts', function (): void {
    $preference = parsedWebhook('user-preferences')->userPreferences()[0];
    $stopped = Notification::from([
        'object' => 'whatsapp_business_account',
        'entry' => [['id' => '102290129340398', 'changes' => [['field' => 'user_preferences', 'value' => [
            'contacts' => [['wa_id' => '16505551234', 'profile' => ['name' => 'Sheena Nelson']]],
            'user_preferences' => [['wa_id' => '16505551234', 'category' => 'marketing_messages', 'value' => 'stop', 'timestamp' => 1731705721]],
        ]]]]],
    ])->userPreferences()[0];

    expect($preference->user?->userId?->value)->toBe('US.13491208655302741918')
        ->and($preference->user?->parentUserId?->value)->toBe('US.ENT.506847293015824')
        ->and($preference->resumedMarketing())->toBeTrue()
        ->and($preference->stoppedMarketing())->toBeFalse()
        ->and($preference->detail)->toBe('User requested to resume marketing messages')
        ->and($preference->at?->getTimestamp())->toBe(1731705721)
        ->and($stopped->stoppedMarketing())->toBeTrue()
        ->and($stopped->user?->name)->toBe('Sheena Nelson');
});

it('reads leads and purchases from Click to WhatsApp ad chats', function (): void {
    $lead = parsedWebhook('automatic-events-lead')->automaticEvents()[0];
    $purchase = parsedWebhook('automatic-events-purchase')->automaticEvents()[0];

    expect($lead->isLead())->toBeTrue()
        ->and($lead->adClickId)->toStartWith('Afc3nYt4TTydumlFFsatFz8bR2yHCtVA92Veu')
        ->and($lead->value)->toBeNull()
        ->and($purchase->isPurchase())->toBeTrue()
        ->and($purchase->currency)->toBe('USD')
        ->and($purchase->value)->toBe(25000)
        ->and($purchase->dedupeKey())->toBe("automatic_event:{$purchase->id}:Purchase");
});

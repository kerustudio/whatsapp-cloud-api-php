<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Webhooks\Notification;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateStatusUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;
use KeruStudio\WhatsAppCloudApi\Webhooks\Webhook;

/**
 * @return array<string, mixed>
 */
function webhookData(string $fixture): array
{
    /** @var array<string, mixed> */
    return json_decode(webhookFixture($fixture), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * @param  array<string, mixed>  $data
 * @return list<string>
 */
function dedupeKeys(array $data): array
{
    return array_map(static fn (Update $update): string => $update->dedupeKey(), Notification::from($data)->updates());
}

it('gives every update a key that is the same when Meta sends it again', function (string $fixture): void {
    $keys = dedupeKeys(webhookData($fixture));

    expect($keys)->not->toBeEmpty()
        ->each->toBeString()->not->toBeEmpty()
        ->and(dedupeKeys(webhookData($fixture)))->toBe($keys);
})->with(array_map(
    static fn (string $path): string => basename($path, '.json'),
    array_filter(
        glob(__DIR__.'/../../Fixtures/webhooks/*.json') ?: [],
        static fn (string $path): bool => Webhook::parse((string) file_get_contents($path))->updates() !== [],
    ),
));

it('keys messages by their ID, whatever batch Meta puts them in', function (): void {
    $alone = webhookData('text');
    $batched = $alone;
    $batched['entry'][0]['changes'][0]['value']['messages'][] = webhookData('image')['entry'][0]['changes'][0]['value']['messages'][0];

    $message = Notification::from($alone)->messages()[0];

    expect($message->dedupeKey())->toBe("message:{$message->id}:text")
        ->and(dedupeKeys($batched)[0])->toBe($message->dedupeKey())
        ->and(dedupeKeys($batched)[1])->not->toBe($message->dedupeKey());
});

it('tells apart each step of a message and each group member\'s read receipt', function (): void {
    $data = webhookData('status-read-group-from-template');
    $status = $data['entry'][0]['changes'][0]['value']['statuses'][0];
    $data['entry'][0]['changes'][0]['value']['statuses'] = [
        $status,
        [...$status, 'recipient_participant_id' => '16505559999'],
        [...$status, 'status' => 'delivered'],
    ];

    $keys = dedupeKeys($data);

    expect(array_unique($keys))->toHaveCount(3)
        ->and($keys[0])->toStartWith("status:{$status['id']}:read:")
        ->and($keys[2])->toStartWith("status:{$status['id']}:delivered:");
});

it('dates account events with the entry\'s time, so a repeated event gets a new key', function (): void {
    $first = webhookData('message-template-status-update');
    $later = $first;
    $later['entry'][0]['time'] += 86400;

    $update = Notification::from($first)->templateStatusUpdates()[0];

    expect($update->at?->getTimestamp())->toBe($first['entry'][0]['time'])
        ->and($update->dedupeKey())->toStartWith(TemplateStatusUpdate::FIELD.':')
        ->and(Notification::from($first)->entries[0]->at?->getTimestamp())->toBe($first['entry'][0]['time'])
        ->and(dedupeKeys($later)[0])->not->toBe($update->dedupeKey());
});

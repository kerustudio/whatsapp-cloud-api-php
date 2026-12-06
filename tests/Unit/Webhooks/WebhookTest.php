<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidWebhook;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\UnknownMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Notification;
use KeruStudio\WhatsAppCloudApi\Webhooks\Webhook;

const APP_SECRET = 'test-app-secret';

it('answers Meta\'s verification request', function (array $query): void {
    expect(Webhook::challenge($query, 'vibecoding'))->toBe('1158201444');
})->with([
    'as sent' => [['hub.mode' => 'subscribe', 'hub.challenge' => '1158201444', 'hub.verify_token' => 'vibecoding']],
    'as PHP parses it into $_GET' => [['hub_mode' => 'subscribe', 'hub_challenge' => '1158201444', 'hub_verify_token' => 'vibecoding']],
]);

it('refuses verification requests that are not Meta\'s', function (array $query): void {
    Webhook::challenge($query, 'vibecoding');
})->with([
    'wrong token' => [['hub.mode' => 'subscribe', 'hub.challenge' => '1', 'hub.verify_token' => 'guess']],
    'wrong mode' => [['hub.mode' => 'unsubscribe', 'hub.challenge' => '1', 'hub.verify_token' => 'vibecoding']],
    'no challenge' => [['hub.mode' => 'subscribe', 'hub.verify_token' => 'vibecoding']],
    'token as an array' => [['hub.mode' => 'subscribe', 'hub.challenge' => '1', 'hub.verify_token' => ['vibecoding']]],
])->throws(InvalidWebhook::class, 'mode or verify token');

it('accepts payloads signed with the app secret', function (): void {
    $payload = webhookFixture('text-2');
    $signature = 'sha256='.hash_hmac('sha256', $payload, APP_SECRET);

    expect(Webhook::hasValidSignature($payload, $signature, APP_SECRET))->toBeTrue()
        ->and(Webhook::hasValidSignature($payload, strtoupper($signature), APP_SECRET))->toBeFalse()
        ->and(Webhook::hasValidSignature($payload, 'sha256='.strtoupper(hash_hmac('sha256', $payload, APP_SECRET)), APP_SECRET))->toBeTrue()
        ->and(Webhook::verifyAndParse($payload, $signature, APP_SECRET)->messages())->toHaveCount(1);
});

it('rejects payloads with a missing or wrong signature', function (?string $signature, string $message): void {
    expect(fn (): Notification => Webhook::verifyAndParse(webhookFixture('text-2'), $signature, APP_SECRET))->toThrow(InvalidWebhook::class, $message);
})->with([
    'missing' => [null, 'no X-Hub-Signature-256'],
    'empty' => ['', 'no X-Hub-Signature-256'],
    'other secret' => ['sha256='.hash_hmac('sha256', webhookFixture('text-2'), 'other'), 'does not match'],
    'sha1' => ['sha1='.hash_hmac('sha1', webhookFixture('text-2'), APP_SECRET), 'does not match'],
    'payload changed' => ['sha256='.hash_hmac('sha256', webhookFixture('text-2').' ', APP_SECRET), 'does not match'],
]);

it('refuses payloads that are not JSON objects', function (string $payload): void {
    Webhook::parse($payload);
})->with(['<html>', '[]', '"text"', ''])->throws(InvalidWebhook::class, 'not a JSON object');

it('reads every one of Meta\'s sample webhooks without losing anything', function (string $file): void {
    $name = basename($file, '.json');
    $notification = parsedWebhook($name);
    $change = json_decode(webhookFixture($name), true)['entry'][0]['changes'][0];
    $value = $change['value'];
    $count = static fn (string $field, string ...$keys): int => $change['field'] === $field
        ? array_sum(array_map(static fn (string $key): int => count($value[$key] ?? []), $keys))
        : 0;

    expect($notification->object)->toBe('whatsapp_business_account')
        ->and($notification->messages())->toHaveCount($count('messages', 'messages'))
        ->and([...$notification->statuses(), ...$notification->payments()])->toHaveCount($count('messages', 'statuses'))
        ->and($notification->calls())->toHaveCount($count('calls', 'calls', 'statuses'))
        ->and($notification->echoes())->toHaveCount($count('smb_message_echoes', 'message_echoes'))
        ->and($notification->historyMedia())->toHaveCount($count('history', 'messages', 'message_echoes'))
        ->and($notification->historyChunks())->toHaveCount($count('history', 'history'));
})->with(fn (): array => glob(__DIR__.'/../../Fixtures/webhooks/*.json'));

it('keeps fields it does not model as Meta sent them', function (): void {
    $notification = Webhook::parse((string) json_encode([
        'object' => 'whatsapp_business_account',
        'entry' => [['id' => '102290129340398', 'changes' => [['field' => 'account_settings_update', 'value' => ['type' => 'calling']]]]],
    ]));

    expect($notification->changes())->toHaveCount(1)
        ->and($notification->changes('account_settings_update')[0]->value)->toBe(['type' => 'calling'])
        ->and($notification->changes('account_settings_update')[0]->parsed)->toBeNull()
        ->and($notification->updates())->toBe([]);
});

it('tolerates malformed parts without failing the whole payload', function (): void {
    $notification = Webhook::parse(json_encode(['object' => 'whatsapp_business_account', 'entry' => [
        'not an entry',
        ['id' => '1', 'changes' => [
            ['value' => []],
            ['field' => 'messages', 'value' => ['messages' => [
                ['type' => 'text', 'text' => ['body' => 'no id']],
                ['id' => 'wamid.A', 'from' => 'not a phone', 'from_user_id' => 'not a bsuid', 'type' => 'text', 'text' => ['body' => 'Hi']],
                ['id' => 'wamid.B', 'type' => 'text', 'text' => 'not an object'],
            ], 'statuses' => [['status' => 'sent'], ['id' => 'wamid.C', 'status' => 'teleported']]]],
        ]],
    ]], JSON_THROW_ON_ERROR));

    [$hi, $broken] = $notification->messages();

    expect($notification->messages())->toHaveCount(2)
        ->and($hi->from)->toBeNull()
        ->and($broken->type())->toBe('text')
        ->and($broken)->toBeInstanceOf(UnknownMessage::class)
        ->and($notification->statuses())->toHaveCount(1)
        ->and($notification->statuses()[0]->status())->toBeNull()
        ->and($notification->statuses()[0]->value)->toBe('teleported');
});

it('tells which business phone number each change came to', function (string $fixture, ?string $phoneNumberId, int $updates): void {
    $change = parsedWebhook($fixture)->changes()[0];

    expect($change->phoneNumberId())->toBe($phoneNumberId)
        ->and($change->updates())->toHaveCount($updates);
})->with([
    'a message' => ['text', '106540352242922', 1],
    'a status' => ['status-delivered', '106540352242922', 1],
    'a group event' => ['group-participants-joined-from-template', '106540352242922', 1],
    'an account event' => ['message-template-status-update', null, 1],
]);

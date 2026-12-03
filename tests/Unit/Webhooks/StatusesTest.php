<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\MessageStatus;

/**
 * @return array<string, mixed>
 */
function rawStatus(string $name): array
{
    return json_decode(webhookFixture($name), true)['entry'][0]['changes'][0]['value']['statuses'][0];
}

it('reads sent statuses with pricing and conversation', function (): void {
    $status = parsedWebhook('status-sent')->statuses()[0];
    $raw = rawStatus('status-sent');

    expect($status->messageId)->toBe($raw['id'])
        ->and($status->status())->toBe(MessageStatus::Sent)
        ->and($status->is(MessageStatus::Sent))->toBeTrue()
        ->and($status->at?->getTimestamp())->toBe((int) $raw['timestamp'])
        ->and($status->recipient?->phone)->toBe($raw['recipient_id'])
        ->and($status->recipient?->userId?->value)->toBe($raw['recipient_user_id'])
        ->and($status->recipient?->name)->toBe(json_decode(webhookFixture('status-sent'), true)['entry'][0]['changes'][0]['value']['contacts'][0]['profile']['name'])
        ->and($status->pricing?->billable)->toBe($raw['pricing']['billable'])
        ->and($status->pricing?->category)->toBe($raw['pricing']['category'])
        ->and($status->conversation?->id)->toBe($raw['conversation']['id'])
        ->and($status->conversation?->category)->toBe($raw['conversation']['origin']['type'])
        ->and($status->group)->toBeNull();
});

it('reads statuses for users known only by BSUID', function (): void {
    $status = parsedWebhook('status-delivered-3')->statuses()[0];

    expect($status->status())->toBe(MessageStatus::Delivered)
        ->and($status->recipient?->phone)->toBeNull()
        ->and($status->recipient?->userId?->value)->toBe(rawStatus('status-delivered-3')['recipient_user_id'])
        ->and($status->recipient?->parentUserId?->value)->toBe(rawStatus('status-delivered-3')['recipient_parent_user_id']);
});

it('reads failed statuses with their errors', function (): void {
    $status = parsedWebhook('status-failed')->statuses()[0];
    $error = rawStatus('status-failed')['errors'][0];

    expect($status->isFailed())->toBeTrue()
        ->and($status->errors[0]->code)->toBe($error['code'])
        ->and($status->errors[0]->toException()->getCode())->toBe($error['code']);
});

it('reads statuses of group messages', function (): void {
    $status = parsedWebhook('status-read-group-from-template')->statuses()[0];

    expect($status->status())->toBe(MessageStatus::Read)
        ->and($status->recipient)->toBeNull()
        ->and($status->group?->id)->toBe('Y2FwaV9ncm91cDoxNzA1NTU1MDEzOToxMjAzNjM0MDQ2OTQyMzM4MjAZD')
        ->and($status->groupParticipant)->toBe('16505551234')
        ->and($status->callbackData)->toBe('order-1042');
});

it('reads app and account errors', function (): void {
    $errors = parsedWebhook('errors')->errors();
    $raw = json_decode(webhookFixture('errors'), true)['entry'][0]['changes'][0]['value']['errors'][0];

    expect($errors)->toHaveCount(1)
        ->and($errors[0]->code)->toBe($raw['code'])
        ->and($errors[0]->title)->toBe($raw['title']);
});

<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\BlocklistFull;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphError;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Identity\User;

const BLOCK_URL = 'https://graph.facebook.com/v27.0/106540352242922/block_users';

/**
 * Meta's mixed result: one user blocked, one not, reported with error 139100.
 *
 * @return array<string, mixed>
 */
function partialBlock(string $succeededKey): array
{
    return [
        'messaging_product' => 'whatsapp',
        'block_users' => [
            $succeededKey => [['input' => '+16505551234', 'wa_id' => '16505551234']],
            'failed_users' => [[
                'input' => '+14155559876',
                'errors' => [['message' => 'Re-engagement required', 'code' => 131047, 'error_data' => ['details' => 'User has not messaged in the last 24 hours']]],
            ]],
        ],
        'error' => [
            'message' => '(#139100) Failed to block/unblock users',
            'type' => 'OAuthException',
            'code' => 139100,
            'error_data' => ['details' => 'Failed to block some users, see the block_users response list for details'],
            'fbtrace_id' => 'Az8or2yhqkZfEZ-_4Qn_Bam',
        ],
    ];
}

it('blocks users by phone number or BSUID', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['messaging_product' => 'whatsapp', 'block_users' => ['added_users' => [
        ['input' => '+16505551234', 'wa_id' => '16505551234'],
        ['input' => 'US.13491208655302741918', 'user_id' => 'US.13491208655302741918'],
    ]]])]);

    $result = $client->blockedUsers()->block('+1 650 555 1234', 'US.13491208655302741918');

    expect($graph->request()->getMethod())->toBe('POST')
        ->and((string) $graph->request()->getUri())->toBe(BLOCK_URL)
        ->and($graph->body())->toBe(['messaging_product' => 'whatsapp', 'block_users' => [
            ['user' => '16505551234'],
            ['user_id' => 'US.13491208655302741918'],
        ]])
        ->and($result->isComplete())->toBeTrue()
        ->and($result->succeeded[0]->phone)->toBe('16505551234')
        ->and($result->succeeded[1]->userId?->value)->toBe('US.13491208655302741918');
});

it('returns partial failures instead of throwing, since some users were blocked', function (string $method, string $succeededKey): void {
    [$client, $graph] = fakeGraph([graphJson(partialBlock($succeededKey), 400)]);

    $result = $client->blockedUsers()->{$method}('16505551234', '14155559876');

    expect($graph->request()->getMethod())->toBe($method === 'block' ? 'POST' : 'DELETE')
        ->and($result->isComplete())->toBeFalse()
        ->and($result->succeeded[0]->phone)->toBe('16505551234')
        ->and($result->failed[0]->input)->toBe('+14155559876')
        ->and($result->failed[0]->errors[0]->code)->toBe(131047)
        ->and($result->failed[0]->errors[0]->details)->toBe('User has not messaged in the last 24 hours');
})->with([['block', 'added_users'], ['unblock', 'removed_users']]);

it('still throws other errors', function (array $response, string $class): void {
    [$client] = fakeGraph([graphJson($response, 400)]);

    expect(fn () => $client->blockedUsers()->block('16505551234'))->toThrow($class);
})->with([
    'full blocklist' => [graphError(139101, 'Blocklist limit reached'), BlocklistFull::class],
    'partial code without a list' => [graphError(139100, 'Failed to block/unblock users'), GraphError::class],
]);

it('unblocks users with a DELETE carrying the list', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['block_users' => ['removed_users' => [['input' => '16505551234', 'wa_id' => '16505551234']]]])]);

    $result = $client->blockedUsers()->unblock(User::withPhone('16505551234'));

    expect($graph->request()->getMethod())->toBe('DELETE')
        ->and($graph->body())->toBe(['messaging_product' => 'whatsapp', 'block_users' => [['user' => '16505551234']]])
        ->and($result->succeeded)->toHaveCount(1);
});

it('refuses empty or oversized requests', function (array $users): void {
    [$client] = fakeGraph([]);

    $client->blockedUsers()->block(...$users);
})->with([
    'none' => [[]],
    'over 1,000' => [array_fill(0, 1001, '16505551234')],
])->throws(InvalidRequest::class, 'between 1 and 1000 users');

it('lists blocked users a page at a time', function (): void {
    [$client, $graph] = fakeGraph([graphJson([
        'data' => [
            ['messaging_product' => 'whatsapp', 'wa_id' => '16505551234'],
            ['messaging_product' => 'whatsapp', 'user_id' => 'US.13491208655302741918'],
        ],
        'paging' => ['cursors' => ['after' => 'eyJvZA', 'before' => 'eyJvZB'], 'next' => BLOCK_URL.'?after=eyJvZA'],
    ])]);

    $page = $client->blockedUsers()->list(limit: 10);

    expect((string) $graph->request()->getUri())->toBe(BLOCK_URL.'?limit=10')
        ->and($page->items[0]->phone)->toBe('16505551234')
        ->and($page->items[1]->userId?->value)->toBe('US.13491208655302741918')
        ->and($page->after)->toBe('eyJvZA')
        ->and($page->hasMore)->toBeTrue()
        ->and(fn () => $client->blockedUsers()->list(limit: 0))->toThrow(InvalidRequest::class, 'at least 1, not 0');
});

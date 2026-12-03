<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidIdentifier;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UsernameChangeLimitReached;
use KeruStudio\WhatsAppCloudApi\Exceptions\UsernameTransferRequired;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Responses\Username\UsernameStatus;

const USERNAME_URL = 'https://graph.facebook.com/v27.0/106540352242922/username';

it('reads the current username', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['username' => 'serenity.spa', 'status' => 'reserved'])]);

    $username = $client->username()->current();

    expect((string) $graph->request()->getUri())->toBe(USERNAME_URL)
        ->and($username->username)->toBe('serenity.spa')
        ->and($username->status())->toBe(UsernameStatus::Reserved)
        ->and($username->hasUsername())->toBeTrue();
});

it('reads a phone number without a username', function (): void {
    [$client] = fakeGraph([graphJson(['status' => 'approved'])]);

    expect($client->username()->current()->hasUsername())->toBeFalse();
});

it('keeps statuses Meta adds later', function (): void {
    [$client] = fakeGraph([graphJson(['username' => 'serenity.spa', 'status' => 'pending_review'])]);

    $username = $client->username()->current();

    expect($username->status())->toBeNull()
        ->and($username->value)->toBe('pending_review');
});

it('requests a username, transferring it within the portfolio when asked', function (bool $transfer, string $action): void {
    [$client, $graph] = fakeGraph([graphJson(['status' => 'approved'])]);

    $username = $client->username()->request('Serenity_Spa', $transfer);

    expect($graph->request()->getMethod())->toBe('POST')
        ->and($graph->body())->toBe(['username' => 'Serenity_Spa', 'transfer_action' => $action])
        ->and($username->username)->toBe('Serenity_Spa')
        ->and($username->status())->toBe(UsernameStatus::Approved);
})->with([[false, 'none'], [true, 'force_transfer']]);

it('refuses usernames that break Meta\'s format rules', function (string $username, string $reason): void {
    [$client] = fakeGraph([]);

    expect(fn () => $client->username()->request($username))->toThrow(InvalidRequest::class, $reason);
})->with([
    'too short' => ['ab', '3 to 35'],
    'too long' => [str_repeat('a', 36), '3 to 35'],
    'accented' => ['señor_spa', '3 to 35'],
    'space' => ['serenity spa', '3 to 35'],
    'digits only' => ['12345', 'at least one letter'],
    'leading period' => ['.serenity', 'period'],
    'trailing period' => ['serenity.', 'period'],
    'double period' => ['serenity..spa', 'period'],
    'www' => ['www.serenity', 'www.'],
    'domain' => ['serenityspa.com', 'domain'],
    'uppercase domain' => ['SerenitySpa.ORG', 'domain'],
]);

it('accepts usernames within the rules', function (string $username): void {
    [$client] = fakeGraph([graphJson(['status' => 'approved'])]);

    expect($client->username()->request($username)->status())->toBe(UsernameStatus::Approved);
})->with(['abc', 'serenity.spa', 'serenity_spa_42', 'S.p.a', str_repeat('a', 35), 'spa.company']);

it('maps username errors to exceptions', function (array $error, string $class): void {
    [$client] = fakeGraph([graphJson($error, 400)]);

    expect(fn () => $client->username()->request('serenity.spa'))->toThrow($class);
})->with([
    'transfer needed' => [graphError(147005, 'Username transfer required'), UsernameTransferRequired::class],
    'change limit' => [graphError(130429, 'Username changed too many times', 2655131), UsernameChangeLimitReached::class],
]);

it('lists reserved usernames', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['data' => [['username_suggestions' => ['serenity.spa', 'serenityspa', 42]]]])]);

    expect($client->username()->suggestions())->toBe(['serenity.spa', 'serenityspa'])
        ->and((string) $graph->request()->getUri())->toBe('https://graph.facebook.com/v27.0/106540352242922/username_suggestions');
});

it('deletes the username', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['success' => true]), graphJson(['success' => false])]);

    expect($client->username()->delete())->toBeTrue()
        ->and($client->username()->delete())->toBeFalse()
        ->and($graph->request()->getMethod())->toBe('DELETE');
});

it('checks the contact book for a user', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['messaging_product' => 'whatsapp', 'contacts' => [['bsuid' => 'US.13491208655302741918', 'present' => true]]])]);

    expect($client->contactBook()->has('US.13491208655302741918'))->toBeTrue()
        ->and((string) $graph->request()->getUri())->toBe('https://graph.facebook.com/v27.0/106540352242922/contact_book?messaging_product=whatsapp&bsuid=US.13491208655302741918');
});

it('answers false for users missing from the contact book', function (array $response): void {
    [$client] = fakeGraph([graphJson($response)]);

    expect($client->contactBook()->has(Bsuid::from('US.13491208655302741918')))->toBeFalse();
})->with([
    'absent' => [['contacts' => [['bsuid' => 'US.13491208655302741918', 'present' => false]]]],
    'another user' => [['contacts' => [['bsuid' => 'US.10492817365520194823', 'present' => true]]]],
    'no contacts' => [[]],
]);

it('deletes contact book entries', function (): void {
    [$client, $graph] = fakeGraph([graphJson(['messaging_product' => 'whatsapp', 'success' => true, 'deleted' => true])]);

    expect($client->contactBook()->delete('US.13491208655302741918'))->toBeTrue()
        ->and($graph->request()->getMethod())->toBe('DELETE')
        ->and($graph->request()->getUri()->getQuery())->toBe('messaging_product=whatsapp&bsuid=US.13491208655302741918');
});

it('refuses parent BSUIDs for the contact book', function (): void {
    [$client] = fakeGraph([]);

    $client->contactBook()->has('US.ENT.11815799212886844830');
})->throws(InvalidIdentifier::class, 'doesn\'t accept parent business-scoped user IDs');

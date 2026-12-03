<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidIdentifier;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\Recipient;
use KeruStudio\WhatsAppCloudApi\Identity\User;

it('accepts business-scoped user IDs', function (string $value): void {
    expect(Bsuid::from($value)->value)->toBe($value);
})->with(['US.13491208655302741918', 'UG.ENT.53321238650044', 'GB.a1B2c3']);

it('rejects strings that are not BSUIDs', function (string $value): void {
    Bsuid::from($value);
})->with(['16505551234', 'us.1349', 'US.ENT.', 'US.ENT.12.34', 'USA.1349', 'US.', 'US.12-34', 'US.'.str_repeat('1', 129)])
    ->throws(InvalidIdentifier::class);

it('knows parent BSUIDs and their country', function (): void {
    expect(Bsuid::from('US.ENT.11815799212886844830')->isParent())->toBeTrue()
        ->and(Bsuid::from('US.13491208655302741918')->isParent())->toBeFalse()
        ->and(Bsuid::from('US.ENTERPRISE1')->isParent())->toBeFalse()
        ->and(Bsuid::from('UG.13491208655302741918')->countryCode())->toBe('UG');
});

it('normalises phone numbers to digits', function (string $phone): void {
    expect(User::withPhone($phone)->phone)->toBe('256772123456');
})->with(['+256 772 123-456', '256772123456', '(256) 772.123.456']);

it('rejects phone numbers it cannot read', function (string $phone): void {
    User::withPhone($phone);
})->with(['0772123456', '12345', 'call me', '+256 772 123 456 789 012'])->throws(InvalidIdentifier::class);

it('needs at least one identifier for a user', function (): void {
    new User(username: 'derrick');
})->throws(InvalidIdentifier::class);

it('compares users by BSUID before phone', function (): void {
    $withBoth = new User('256772123456', Bsuid::from('UG.111'));

    expect($withBoth->is(User::withBsuid('UG.111')))->toBeTrue()
        ->and($withBoth->is(new User('256772123456', Bsuid::from('UG.222'))))->toBeFalse()
        ->and($withBoth->is(User::withPhone('+256 772 123456')))->toBeTrue()
        ->and(User::withBsuid('UG.111')->is(User::withPhone('256772123456')))->toBeFalse();
});

it('addresses recipients the way the Messages API expects', function (mixed $recipient, array $fields): void {
    expect(Recipient::from($recipient)->toArray())->toBe($fields);
})->with([
    'phone' => ['+1 650 555 1234', ['recipient_type' => 'individual', 'to' => '16505551234']],
    'bsuid string' => ['US.13491208655302741918', ['recipient_type' => 'individual', 'recipient' => 'US.13491208655302741918']],
    'bsuid' => [Bsuid::from('US.ENT.11815799212886844830'), ['recipient_type' => 'individual', 'recipient' => 'US.ENT.11815799212886844830']],
    'user with both' => [new User('16505551234', Bsuid::from('US.1349')), ['recipient_type' => 'individual', 'to' => '16505551234', 'recipient' => 'US.1349']],
    'user with a parent bsuid only' => [new User(parentUserId: Bsuid::from('US.ENT.11815799212886844830')), ['recipient_type' => 'individual', 'recipient' => 'US.ENT.11815799212886844830']],
    'group' => [Group::id('Y2FwaV9ncm91cDoxNzA1NTU1MDEzOToxMjAzNjM0MDQ2OTQyMzM4MjAZD'), ['recipient_type' => 'group', 'to' => 'Y2FwaV9ncm91cDoxNzA1NTU1MDEzOToxMjAzNjM0MDQ2OTQyMzM4MjAZD']],
]);

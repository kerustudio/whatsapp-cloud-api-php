<?php

declare(strict_types=1);

use KeruStudio\WhatsAppCloudApi\Contracts\PartnerClientContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\MessageHistory\DeliveryStatus;
use KeruStudio\WhatsAppCloudApi\Partners\InvoiceCurrency;
use KeruStudio\WhatsAppCloudApi\Partners\MigrationStatus;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionPendingRequest;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionRole;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionStatus;
use KeruStudio\WhatsAppCloudApi\Partners\Task;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeMethod;
use KeruStudio\WhatsAppCloudApi\PhoneNumbers\CodeVerificationStatus;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\CreditAllocation;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\PreverifiedNumber;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\SolutionAccessToken;
use KeruStudio\WhatsAppCloudApi\Testing\Partners\PartnerClientFake;

it('stands in for the partner client', function (): void {
    $partner = new PartnerClientFake;

    expect($partner)->toBeInstanceOf(PartnerClientContract::class)
        ->and($partner->phoneNumbers('1'))->toBe($partner->phoneNumbers('1'))
        ->and($partner->messageHistory('1'))->toBe($partner->messageHistory('1'))
        ->and($partner->phoneNumbers('1'))->not->toBe($partner->phoneNumbers('2'));
});

it('exchanges each Embedded Signup code once, for its token', function (): void {
    $signup = (new PartnerClientFake)->signup()->withCode('code', 'customer-token', ['102290129340398']);

    expect($signup->exchangeCode('code'))->toBe('customer-token')
        ->and($signup->debugToken('customer-token')->businessAccountIds())->toBe(['102290129340398'])
        ->and($signup->debugToken('other-token')->valid)->toBeFalse()
        ->and(fn (): string => $signup->exchangeCode('code'))->toThrow(GraphException::class, 'expired');
});

it('assigns users only to accounts it knows', function (): void {
    $accounts = (new PartnerClientFake)->businessAccounts();
    $accounts->addOwned('1', 'Own account');
    $accounts->addClient('2', 'Customer account', 'UGX');
    $accounts->addSystemUser('2', '127034910092742', 'Lucky Shrub System User');

    $accounts->assignUser('2', '127034910092742', Task::Messaging, Task::Messaging);

    expect($accounts->owned()->items[0]->name)->toBe('Own account')
        ->and($accounts->clients()->items[0]->currency)->toBe('UGX')
        ->and($accounts->assignedUsers('2')->items[0]->tasks())->toBe([Task::Messaging])
        ->and($accounts->systemUsers('2')[0]->name)->toBe('Lucky Shrub System User')
        ->and(fn () => $accounts->assignUser('3', '127034910092742', Task::Manage))->toThrow(GraphException::class, "'3' does not exist");

    $accounts->removeUser('2', '127034910092742');

    expect($accounts->assignedUsers('2')->items)->toBe([])
        ->and(fn () => $accounts->removeUser('2', '127034910092742'))->toThrow(GraphException::class);
});

it('adds phone numbers unverified, and only once', function (): void {
    $phoneNumbers = (new PartnerClientFake)->phoneNumbers('102290129340398');

    $id = $phoneNumbers->add('256', '772123456', 'Kololo Kitchen');
    $number = $phoneNumbers->list()->items[0];

    expect($number->id)->toBe($id)
        ->and($number->displayPhoneNumber)->toBe('+256 772123456')
        ->and($number->verifiedName)->toBe('Kololo Kitchen')
        ->and($number->codeVerificationStatus)->toBe('NOT_VERIFIED')
        ->and(fn (): string => $phoneNumbers->add('256', '772123456', 'Kololo Kitchen'))->toThrow(GraphException::class, 'already')
        ->and(fn (): string => $phoneNumbers->add('+256', '772123456', 'Kololo Kitchen'))->toThrow(InvalidRequest::class);
});

it('verifies pre-verified numbers for 90 days', function (): void {
    $pool = (new PartnerClientFake)->preverifiedNumbers();
    $id = $pool->add('+256772123456');

    expect(fn () => $pool->verifyCode($id, '123456'))->toThrow(GraphException::class, 'incorrect');

    $pool->requestCode($id, CodeMethod::Voice, 'en');

    expect(fn () => $pool->verifyCode($id, '654321'))->toThrow(GraphException::class, 'incorrect');

    $pool->verifyCode($id, '123456');
    $number = $pool->retrieve($id);

    expect($number->status())->toBe(CodeVerificationStatus::Verified)
        ->and($number->verifiedAt?->diff($number->expiresAt ?? new DateTimeImmutable)->days)->toBe(90)
        ->and($pool->list(CodeVerificationStatus::NotVerified)->items)->toBe([])
        ->and(fn () => $pool->requestCode($id, CodeMethod::Sms, 'en'))->toThrow(GraphException::class, '45 days')
        ->and(fn (): string => $pool->add('+256772123456'))->toThrow(GraphException::class, 'already');

    $pool->expire($id);
    $pool->requestCode($id, CodeMethod::Sms, 'en');

    expect($pool->list(CodeVerificationStatus::Expired)->items)->toHaveCount(1);
});

it('shares pre-verified numbers and forgets deleted ones', function (): void {
    $pool = (new PartnerClientFake)->preverifiedNumbers();
    $id = $pool->add('+256772123456');

    $pool->share($id, '520744086200222');
    expect($pool->partners($id)->items[0]->id)->toBe('520744086200222');

    $pool->unshare($id, '520744086200222');
    expect($pool->partners($id)->items)->toBe([]);

    $pool->delete($id);
    expect(fn (): PreverifiedNumber => $pool->retrieve($id))->toThrow(GraphException::class, 'does not exist');
});

it('moves solutions through Meta\'s states', function (): void {
    $solutions = (new PartnerClientFake)->solutions();
    $owned = $solutions->create('Kololo + CRM', '21202248997039', partnerPermissions: [Task::Messaging]);
    $received = $solutions->receive('Lucky Shrub + Ads', '21202248997039');

    expect($solutions->retrieve($owned)->status())->toBe(SolutionStatus::Initiated)
        ->and($solutions->list(SolutionRole::Partner)->items[0]->id)->toBe($received)
        ->and(fn (): string => $solutions->create('Kololo', '1', [Task::Manage]))->toThrow(InvalidRequest::class, 'Only MESSAGING')
        ->and(fn (): SolutionAccessToken => $solutions->accessToken($received, '506914307656634'))->toThrow(GraphException::class, 'INITIATED');

    $solutions->accept($received);
    $solutions->reject($owned);

    expect($solutions->retrieve($received)->status())->toBe(SolutionStatus::Active)
        ->and($solutions->retrieve($owned)->status())->toBe(SolutionStatus::Rejected)
        ->and(fn () => $solutions->reject($received))->toThrow(GraphException::class)
        ->and($solutions->accessToken($received, '506914307656634')->accessToken)->toContain($received);

    $solutions->onboard($received, '102290129340398');
    $solutions->requestDeactivation($received);

    expect($solutions->retrieve($received)->pendingRequest())->toBe(SolutionPendingRequest::PendingDeactivation)
        ->and($solutions->forBusinessAccount('102290129340398')->items)->toHaveCount(1);

    $solutions->rejectDeactivation($received);
    $solutions->requestDeactivation($received);
    $solutions->acceptDeactivation($received);

    expect($solutions->retrieve($received)->status())->toBe(SolutionStatus::Deactivated);
});

it('keeps migration intents until a test moves them', function (): void {
    $migrations = (new PartnerClientFake)->migrations();
    $id = $migrations->toSolution('102290129340398', '795033096057724');

    expect($migrations->retrieve($id)->status())->toBe(MigrationStatus::Initiated)
        ->and($migrations->retrieve($migrations->toApp('102290129340398'))->solutionId)->toBeNull();

    $migrations->setStatus($id, MigrationStatus::Completed);

    expect($migrations->retrieve($id)->status())->toBe(MigrationStatus::Completed);
});

it('shares lines of credit and keeps revoked sharing as deleted', function (): void {
    $credit = (new PartnerClientFake)->creditLines();
    $line = $credit->addCreditLine('1972385232742146', 'Lucky Shrub Partners');

    $allocation = $credit->shareAndAttach($line->id, '102290129340398', InvoiceCurrency::Usd);
    $credit->revoke($allocation->id);

    expect($credit->list()->items)->toHaveCount(1)
        ->and($credit->allocations($line->id, 'fake-business-102290129340398'))->toHaveCount(1)
        ->and($credit->allocations($line->id, 'another'))->toBe([])
        ->and($credit->allocation($allocation->id)->requestStatus)->toBe('DELETED')
        ->and(fn (): CreditAllocation => $credit->shareAndAttach('unknown', '1', InvoiceCurrency::Usd))->toThrow(GraphException::class);
});

it('records Marketing Messages Lite onboarding for connected businesses', function (): void {
    $businesses = (new PartnerClientFake)->clientBusinesses();
    $businesses->connect('506914307656634', 'Lucky Shrub');

    $requestId = $businesses->onboardToMarketingMessagesLite('506914307656634', '795033096057724');

    expect($businesses->list()->items[0]->name)->toBe('Lucky Shrub')
        ->and($businesses->onboardingRequests())->toBe([$requestId => ['businessId' => '506914307656634', 'solutionId' => '795033096057724']])
        ->and(fn (): string => $businesses->onboardToMarketingMessagesLite('unknown'))->toThrow(GraphException::class);
});

it('keeps the message histories a test records', function (): void {
    $history = (new PartnerClientFake)->messageHistory('106540352242922');
    $entry = $history->record('wamid.A', DeliveryStatus::Sent, DeliveryStatus::Delivered, DeliveryStatus::Read);
    $history->record('wamid.B', DeliveryStatus::Error);

    expect($history->list()->items)->toHaveCount(2)
        ->and($history->list('wamid.A')->items[0]->id)->toBe($entry->id)
        ->and($history->events($entry->id)->items)->toHaveCount(3)
        ->and($history->events($entry->id, DeliveryStatus::Read)->items[0]->deliveryStatus())->toBe(DeliveryStatus::Read)
        ->and(fn (): Page => $history->events('unknown'))->toThrow(GraphException::class);
});

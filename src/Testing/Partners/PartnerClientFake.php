<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\PartnerClientContract;

/**
 * A partner client for tests: nothing leaves the process, and each resource keeps its state in
 * memory. It implements {@see PartnerClientContract}, so it stands in for the real client.
 */
final class PartnerClientFake implements PartnerClientContract
{
    private readonly EmbeddedSignupFake $signup;

    private readonly PartnerBusinessAccountsFake $businessAccounts;

    private readonly PreverifiedNumbersFake $preverifiedNumbers;

    private readonly SolutionsFake $solutions;

    private readonly MigrationsFake $migrations;

    private readonly CreditLinesFake $creditLines;

    private readonly ClientBusinessesFake $clientBusinesses;

    /** @var array<string, PartnerPhoneNumbersFake> */
    private array $phoneNumbers = [];

    /** @var array<string, MessageHistoryFake> */
    private array $messageHistories = [];

    public function __construct(
        private readonly string $appId = '530117429394781',
        private readonly string $businessId = '506914307656634',
    ) {
        $this->signup = new EmbeddedSignupFake;
        $this->businessAccounts = new PartnerBusinessAccountsFake;
        $this->preverifiedNumbers = new PreverifiedNumbersFake;
        $this->solutions = new SolutionsFake($appId);
        $this->migrations = new MigrationsFake;
        $this->creditLines = new CreditLinesFake;
        $this->clientBusinesses = new ClientBusinessesFake;
    }

    public function signup(): EmbeddedSignupFake
    {
        return $this->signup;
    }

    public function businessAccounts(): PartnerBusinessAccountsFake
    {
        return $this->businessAccounts;
    }

    public function phoneNumbers(string $businessAccountId): PartnerPhoneNumbersFake
    {
        return $this->phoneNumbers[$businessAccountId] ??= new PartnerPhoneNumbersFake($businessAccountId);
    }

    public function preverifiedNumbers(): PreverifiedNumbersFake
    {
        return $this->preverifiedNumbers;
    }

    public function solutions(): SolutionsFake
    {
        return $this->solutions;
    }

    public function migrations(): MigrationsFake
    {
        return $this->migrations;
    }

    public function creditLines(): CreditLinesFake
    {
        return $this->creditLines;
    }

    public function clientBusinesses(): ClientBusinessesFake
    {
        return $this->clientBusinesses;
    }

    public function messageHistory(string $phoneNumberId): MessageHistoryFake
    {
        return $this->messageHistories[$phoneNumberId] ??= new MessageHistoryFake;
    }

    public function appId(): string
    {
        return $this->appId;
    }

    public function businessId(): string
    {
        return $this->businessId;
    }
}

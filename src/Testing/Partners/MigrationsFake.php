<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MigrationsContract;
use KeruStudio\WhatsAppCloudApi\Partners\MigrationStatus;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\MigrationIntent;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Testing\FakeErrors;

/**
 * Keeps migration intents in memory. Each starts `INITIATED` and moves only when a test calls
 * {@see setStatus()}, as the customer's approval would.
 */
final class MigrationsFake implements MigrationsContract
{
    /** @var array<string, MigrationIntent> */
    private array $intents = [];

    public function toSolution(string $businessAccountId, string $solutionId): string
    {
        return $this->add($businessAccountId, Guard::filled($solutionId, 'solution ID'));
    }

    public function toApp(string $businessAccountId): string
    {
        return $this->add($businessAccountId, null);
    }

    public function retrieve(string $intentId): MigrationIntent
    {
        return $this->intents[Guard::filled($intentId, 'migration intent ID')] ?? throw FakeErrors::unknownObject($intentId);
    }

    public function setStatus(string $intentId, MigrationStatus $status): void
    {
        $intent = $this->retrieve($intentId);

        $this->intents[$intentId] = new MigrationIntent($intent->id, $status->value, $intent->solutionId, $intent->destinationBusinessAccountId, $intent->sourceBusinessAccountId);
    }

    private function add(string $businessAccountId, ?string $solutionId): string
    {
        $id = sprintf('8%014d', count($this->intents) + 1);
        $this->intents[$id] = new MigrationIntent($id, MigrationStatus::Initiated->value, $solutionId, null, Guard::filled($businessAccountId, 'business account ID'));

        return $id;
    }
}

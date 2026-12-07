<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PartnerBusinessAccountsContract;
use KeruStudio\WhatsAppCloudApi\Partners\Task;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\PartnerBusinessAccounts;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\BusinessAccountInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\AssignedUser;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\SystemUser;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Testing\FakeErrors;

/**
 * The owned and client business accounts a test adds, with their assigned users. Users can be
 * assigned only to an account the fake knows.
 */
final class PartnerBusinessAccountsFake implements PartnerBusinessAccountsContract
{
    /** @var array<string, BusinessAccountInfo> */
    private array $owned = [];

    /** @var array<string, BusinessAccountInfo> */
    private array $clients = [];

    /** @var array<string, array<string, AssignedUser>> */
    private array $assignedUsers = [];

    /** @var array<string, list<SystemUser>> */
    private array $systemUsers = [];

    public function addOwned(string $id, string $name, string $currency = 'USD'): BusinessAccountInfo
    {
        return $this->owned[$id] = $this->account($id, $name, $currency);
    }

    public function addClient(string $id, string $name, string $currency = 'USD'): BusinessAccountInfo
    {
        return $this->clients[$id] = $this->account($id, $name, $currency);
    }

    public function addSystemUser(string $businessAccountId, string $id, string $name, string $role = 'ADMIN'): SystemUser
    {
        $this->find($businessAccountId);

        return $this->systemUsers[$businessAccountId][] = new SystemUser($id, $name, $role);
    }

    /**
     * @return Page<BusinessAccountInfo>
     */
    public function owned(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, PartnerBusinessAccounts::MAX_PER_PAGE, 'page size');

        return new Page(array_values($this->owned), null, null, false);
    }

    /**
     * @return Page<BusinessAccountInfo>
     */
    public function clients(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, PartnerBusinessAccounts::MAX_PER_PAGE, 'page size');

        return new Page(array_values($this->clients), null, null, false);
    }

    public function assignUser(string $businessAccountId, string $userId, Task ...$tasks): void
    {
        Guard::count($tasks, 1, count(Task::cases()), 'tasks');
        $this->find($businessAccountId);

        $taskValues = array_values(array_unique(array_map(static fn (Task $task): string => $task->value, $tasks)));
        $this->assignedUsers[$businessAccountId][$userId] = new AssignedUser(Guard::filled($userId, 'user ID'), null, $taskValues, 'SYSTEM_USER');
    }

    /**
     * @return Page<AssignedUser>
     */
    public function assignedUsers(string $businessAccountId, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, PartnerBusinessAccounts::MAX_PER_PAGE, 'page size');
        $this->find($businessAccountId);

        return new Page(array_values($this->assignedUsers[$businessAccountId] ?? []), null, null, false);
    }

    public function removeUser(string $businessAccountId, string $userId): void
    {
        $this->find($businessAccountId);

        if (! isset($this->assignedUsers[$businessAccountId][$userId])) {
            throw FakeErrors::unknownObject($userId);
        }

        unset($this->assignedUsers[$businessAccountId][$userId]);
    }

    /**
     * @return list<SystemUser>
     */
    public function systemUsers(string $businessAccountId): array
    {
        $this->find($businessAccountId);

        return $this->systemUsers[$businessAccountId] ?? [];
    }

    private function find(string $businessAccountId): BusinessAccountInfo
    {
        return $this->owned[$businessAccountId] ?? $this->clients[$businessAccountId] ?? throw FakeErrors::unknownObject($businessAccountId);
    }

    private function account(string $id, string $name, string $currency): BusinessAccountInfo
    {
        return BusinessAccountInfo::from(['id' => $id, 'name' => $name, 'currency' => $currency, 'timezone_id' => '1'])
            ?? throw FakeErrors::unknownObject($id);
    }
}

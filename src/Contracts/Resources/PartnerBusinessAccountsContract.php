<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Partners\Task;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\BusinessAccountInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\AssignedUser;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\SystemUser;

interface PartnerBusinessAccountsContract
{
    /**
     * @return Page<BusinessAccountInfo>
     */
    public function owned(?int $limit = null, ?string $after = null, ?string $before = null): Page;

    /**
     * @return Page<BusinessAccountInfo>
     */
    public function clients(?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function assignUser(string $businessAccountId, string $userId, Task ...$tasks): void;

    /**
     * @return Page<AssignedUser>
     */
    public function assignedUsers(string $businessAccountId, ?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function removeUser(string $businessAccountId, string $userId): void;

    /**
     * @return list<SystemUser>
     */
    public function systemUsers(string $businessAccountId): array;
}

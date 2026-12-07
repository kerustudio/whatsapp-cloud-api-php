<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Partners\SolutionRole;
use KeruStudio\WhatsAppCloudApi\Partners\Task;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\Solution;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\SolutionAccessToken;

interface SolutionsContract
{
    /**
     * @param  list<Task>  $ownerPermissions
     * @param  list<Task>  $partnerPermissions
     */
    public function create(string $name, string $partnerAppId, array $ownerPermissions = [], array $partnerPermissions = []): string;

    /**
     * @return Page<Solution>
     */
    public function list(?SolutionRole $role = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page;

    /**
     * @return Page<Solution>
     */
    public function forBusinessAccount(string $businessAccountId, ?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function retrieve(string $solutionId): Solution;

    public function accept(string $solutionId): void;

    public function reject(string $solutionId): void;

    public function requestDeactivation(string $solutionId): void;

    public function acceptDeactivation(string $solutionId): void;

    public function rejectDeactivation(string $solutionId): void;

    public function accessToken(string $solutionId, string $businessId): SolutionAccessToken;
}

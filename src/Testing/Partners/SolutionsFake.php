<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing\Partners;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\SolutionsContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionPendingRequest;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionRole;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionStatus;
use KeruStudio\WhatsAppCloudApi\Partners\Task;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\Solutions;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\Solution;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\SolutionAccessToken;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Testing\FakeErrors;

/**
 * Multi-partner solutions that follow Meta's states. A created solution waits for its partner,
 * and {@see receive()} adds one sent to the client's app. A sent solution can be accepted or
 * rejected once. Deactivating an active one waits for the other side's answer.
 */
final class SolutionsFake implements SolutionsContract
{
    /** @var array<string, Solution> */
    private array $solutions = [];

    /** @var array<string, SolutionRole> */
    private array $roles = [];

    /** @var array<string, list<string>> */
    private array $businessAccounts = [];

    private int $created = 0;

    public function __construct(private readonly string $appId = 'fake-app') {}

    /**
     * @param  list<Task>  $ownerPermissions
     * @param  list<Task>  $partnerPermissions
     */
    public function create(string $name, string $partnerAppId, array $ownerPermissions = [], array $partnerPermissions = []): string
    {
        if (mb_strlen(Guard::text($name, Solutions::MAX_NAME_LENGTH, 'solution name')) < Solutions::MIN_NAME_LENGTH) {
            throw InvalidRequest::invalid('solution name', 'must be at least '.Solutions::MIN_NAME_LENGTH.' characters');
        }

        foreach ([...$ownerPermissions, ...$partnerPermissions] as $permission) {
            if ($permission !== Task::Messaging) {
                throw InvalidRequest::invalid('permissions', "[{$permission->value}] can't be configured. Only MESSAGING can");
            }
        }

        Guard::filled($partnerAppId, 'partner app ID');

        return $this->add($name, $this->appId, SolutionRole::Owner);
    }

    /**
     * Adds a solution another app sent to the client's app, and returns its ID.
     */
    public function receive(string $name, string $ownerAppId): string
    {
        return $this->add($name, $ownerAppId, SolutionRole::Partner);
    }

    /**
     * Records a business account onboarded through an active solution.
     */
    public function onboard(string $solutionId, string $businessAccountId): void
    {
        $this->expect($solutionId, SolutionStatus::Active);

        $this->businessAccounts[$solutionId][] = $businessAccountId;
    }

    /**
     * @return Page<Solution>
     */
    public function list(?SolutionRole $role = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, Solutions::MAX_PER_PAGE, 'page size');

        $solutions = array_filter($this->solutions, fn (Solution $solution): bool => ! $role instanceof SolutionRole || $this->roles[$solution->id] === $role);

        return new Page(array_values($solutions), null, null, false);
    }

    /**
     * @return Page<Solution>
     */
    public function forBusinessAccount(string $businessAccountId, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, Solutions::MAX_PER_PAGE, 'page size');

        $solutions = array_filter($this->solutions, fn (Solution $solution): bool => in_array($businessAccountId, $this->businessAccounts[$solution->id] ?? [], true));

        return new Page(array_values($solutions), null, null, false);
    }

    public function retrieve(string $solutionId): Solution
    {
        return $this->solutions[Guard::filled($solutionId, 'solution ID')] ?? throw FakeErrors::unknownObject($solutionId);
    }

    public function accept(string $solutionId): void
    {
        $this->expect($solutionId, SolutionStatus::Initiated);
        $this->update($solutionId, SolutionStatus::Active, SolutionPendingRequest::None);
    }

    public function reject(string $solutionId): void
    {
        $this->expect($solutionId, SolutionStatus::Initiated);
        $this->update($solutionId, SolutionStatus::Rejected, SolutionPendingRequest::None);
    }

    public function requestDeactivation(string $solutionId): void
    {
        $this->expect($solutionId, SolutionStatus::Active, SolutionPendingRequest::None);
        $this->update($solutionId, SolutionStatus::Active, SolutionPendingRequest::PendingDeactivation);
    }

    public function acceptDeactivation(string $solutionId): void
    {
        $this->expect($solutionId, SolutionStatus::Active, SolutionPendingRequest::PendingDeactivation);
        $this->update($solutionId, SolutionStatus::Deactivated, SolutionPendingRequest::None);
    }

    public function rejectDeactivation(string $solutionId): void
    {
        $this->expect($solutionId, SolutionStatus::Active, SolutionPendingRequest::PendingDeactivation);
        $this->update($solutionId, SolutionStatus::Active, SolutionPendingRequest::None);
    }

    public function accessToken(string $solutionId, string $businessId): SolutionAccessToken
    {
        $this->expect($solutionId, SolutionStatus::Active);

        return new SolutionAccessToken("fake-solution-token-{$solutionId}-".Guard::filled($businessId, 'business ID'), new DateTimeImmutable('+60 days'));
    }

    private function add(string $name, string $ownerAppId, SolutionRole $role): string
    {
        $id = sprintf('7%014d', ++$this->created);
        $this->solutions[$id] = new Solution($id, $name, SolutionStatus::Initiated->value, SolutionPendingRequest::PendingActivation->value, $ownerAppId, [Task::Messaging->value]);
        $this->roles[$id] = $role;

        return $id;
    }

    private function expect(string $solutionId, SolutionStatus $status, ?SolutionPendingRequest $pendingRequest = null): void
    {
        $solution = $this->retrieve($solutionId);

        if ($solution->status() !== $status || ($pendingRequest instanceof SolutionPendingRequest && $solution->pendingRequest() !== $pendingRequest)) {
            throw FakeErrors::invalidParameter("The solution is {$solution->statusValue}, with {$solution->pendingRequestValue} pending.");
        }
    }

    private function update(string $solutionId, SolutionStatus $status, SolutionPendingRequest $pendingRequest): void
    {
        $solution = $this->solutions[$solutionId];

        $this->solutions[$solutionId] = new Solution($solution->id, $solution->name, $status->value, $pendingRequest->value, $solution->ownerAppId, $solution->ownerPermissions, $solution->partners);
    }
}

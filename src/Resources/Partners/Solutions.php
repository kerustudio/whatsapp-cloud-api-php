<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\SolutionsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionRole;
use KeruStudio\WhatsAppCloudApi\Partners\Task;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\Solution;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\SolutionAccessToken;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * Multi-partner solutions, which let a Solution Partner and a Tech Provider onboard customers
 * together through one Embedded Signup. A solution is sent to the partner on creation and
 * can't be declined once accepted. Deactivating an active solution needs the partner's
 * agreement. Only the `MESSAGING` permission can be configured.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/multi-partner-solutions
 */
final readonly class Solutions implements SolutionsContract
{
    public const MIN_NAME_LENGTH = 2;

    public const MAX_NAME_LENGTH = 75;

    public const MAX_PER_PAGE = 100;

    public function __construct(
        private TransporterContract $transporter,
        private string $appId,
    ) {}

    /**
     * Creates a solution owned by the client's app and sends it to the partner app, and returns
     * its ID.
     *
     * @param  list<Task>  $ownerPermissions
     * @param  list<Task>  $partnerPermissions
     */
    public function create(string $name, string $partnerAppId, array $ownerPermissions = [], array $partnerPermissions = []): string
    {
        $solutionName = Guard::text($name, self::MAX_NAME_LENGTH, 'solution name');

        if (mb_strlen($solutionName) < self::MIN_NAME_LENGTH) {
            throw InvalidRequest::invalid('solution name', 'must be at least '.self::MIN_NAME_LENGTH.' characters');
        }

        $data = $this->transporter->request(Payload::post($this->appId.'/whatsapp_business_solution', [
            'solution_name' => $solutionName,
            'partner_app_id' => Guard::filled($partnerAppId, 'partner app ID'),
            'owner_permissions' => $this->permissions($ownerPermissions, 'owner permissions'),
            'partner_permissions' => $this->permissions($partnerPermissions, 'partner permissions'),
        ]));

        return Data::id($data, 'solution_id') ?? throw UnexpectedResponse::missing('solution ID', $data);
    }

    /**
     * Solutions the client's app owns or is a partner in, or only those of one role.
     *
     * @return Page<Solution>
     */
    public function list(?SolutionRole $role = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get($this->appId.'/whatsapp_business_solutions', array_filter([
            'fields' => Solution::FIELDS,
            'role' => $role?->value,
            ...Page::query($limit, $after, $before),
        ], static fn (int|string|null $value): bool => $value !== null)));

        return Page::from($data, Data::objects($data, 'data'), Solution::from(...));
    }

    /**
     * The solutions a business account was onboarded through.
     *
     * @return Page<Solution>
     */
    public function forBusinessAccount(string $businessAccountId, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get(Guard::filled($businessAccountId, 'business account ID').'/solutions', [
            'fields' => Solution::FIELDS,
            ...Page::query($limit, $after, $before),
        ]));

        return Page::from($data, Data::objects($data, 'data'), Solution::from(...));
    }

    public function retrieve(string $solutionId): Solution
    {
        $data = $this->transporter->request(Payload::get($this->path($solutionId), ['fields' => Solution::DETAIL_FIELDS]));

        return Solution::from($data) ?? throw UnexpectedResponse::missing('solution ID', $data);
    }

    public function accept(string $solutionId): void
    {
        $this->transporter->request(Payload::post($this->path($solutionId).'/accept'));
    }

    public function reject(string $solutionId): void
    {
        $this->transporter->request(Payload::post($this->path($solutionId).'/reject'));
    }

    public function requestDeactivation(string $solutionId): void
    {
        $this->transporter->request(Payload::post($this->path($solutionId).'/send_deactivation_request'));
    }

    public function acceptDeactivation(string $solutionId): void
    {
        $this->transporter->request(Payload::post($this->path($solutionId).'/accept_deactivation_request'));
    }

    public function rejectDeactivation(string $solutionId): void
    {
        $this->transporter->request(Payload::post($this->path($solutionId).'/reject_deactivation_request'));
    }

    /**
     * A token for a customer business that shared a business account with the solution.
     */
    public function accessToken(string $solutionId, string $businessId): SolutionAccessToken
    {
        $data = $this->transporter->request(Payload::get($this->path($solutionId).'/access_token', [
            'business_id' => Guard::filled($businessId, 'business ID'),
        ]));

        return SolutionAccessToken::from($data) ?? throw UnexpectedResponse::missing('access token', $data);
    }

    /**
     * @param  list<Task>  $permissions
     * @return list<string>
     */
    private function permissions(array $permissions, string $field): array
    {
        foreach ($permissions as $permission) {
            if ($permission !== Task::Messaging) {
                throw InvalidRequest::invalid($field, "[{$permission->value}] can't be configured. Only MESSAGING can");
            }
        }

        return array_values(array_unique(array_map(static fn (Task $task): string => $task->value, $permissions)));
    }

    private function path(string $solutionId): string
    {
        return Guard::filled($solutionId, 'solution ID');
    }
}

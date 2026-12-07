<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\PartnerBusinessAccountsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Partners\Task;
use KeruStudio\WhatsAppCloudApi\Responses\BusinessAccounts\BusinessAccountInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\AssignedUser;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\SystemUser;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The WhatsApp Business Accounts a business portfolio owns, those its customers shared with it,
 * and who may work on each.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/manage-accounts
 */
final readonly class PartnerBusinessAccounts implements PartnerBusinessAccountsContract
{
    public const MAX_PER_PAGE = 100;

    public function __construct(
        private TransporterContract $transporter,
        private string $businessId,
    ) {}

    /**
     * @return Page<BusinessAccountInfo>
     */
    public function owned(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        return $this->accounts('owned_whatsapp_business_accounts', $limit, $after, $before);
    }

    /**
     * Business accounts customers shared with the portfolio, through Embedded Signup or a
     * multi-partner solution.
     *
     * @return Page<BusinessAccountInfo>
     */
    public function clients(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        return $this->accounts('client_whatsapp_business_accounts', $limit, $after, $before);
    }

    public function assignUser(string $businessAccountId, string $userId, Task ...$tasks): void
    {
        Guard::count($tasks, 1, count(Task::cases()), 'tasks');

        $this->transporter->request(Payload::post(Guard::filled($businessAccountId, 'business account ID').'/assigned_users', query: [
            'user' => Guard::filled($userId, 'user ID'),
            'tasks' => json_encode(array_values(array_unique(array_map(static fn (Task $task): string => $task->value, $tasks))), JSON_THROW_ON_ERROR),
        ]));
    }

    /**
     * @return Page<AssignedUser>
     */
    public function assignedUsers(string $businessAccountId, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get(Guard::filled($businessAccountId, 'business account ID').'/assigned_users', [
            'business' => $this->businessId,
            'fields' => AssignedUser::FIELDS,
            ...Page::query($limit, $after, $before),
        ]));

        return Page::from($data, Data::objects($data, 'data'), AssignedUser::from(...));
    }

    public function removeUser(string $businessAccountId, string $userId): void
    {
        $this->transporter->request(Payload::delete(
            Guard::filled($businessAccountId, 'business account ID').'/assigned_users',
            ['user' => Guard::filled($userId, 'user ID')],
        ));
    }

    /**
     * @return list<SystemUser>
     */
    public function systemUsers(string $businessAccountId): array
    {
        $data = $this->transporter->request(Payload::get(Guard::filled($businessAccountId, 'business account ID').'/system_users'));

        return array_values(array_filter(array_map(SystemUser::from(...), Data::objects($data, 'data'))));
    }

    /**
     * @return Page<BusinessAccountInfo>
     */
    private function accounts(string $edge, ?int $limit, ?string $after, ?string $before): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get($this->businessId.'/'.$edge, [
            'fields' => BusinessAccountInfo::FIELDS,
            ...Page::query($limit, $after, $before),
        ]));

        return Page::from($data, Data::objects($data, 'data'), BusinessAccountInfo::from(...));
    }
}

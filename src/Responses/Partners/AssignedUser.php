<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Partners;

use KeruStudio\WhatsAppCloudApi\Partners\Task;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A person or system user with access to a business account, and what they may do there. The
 * tasks stay as sent, and {@see tasks()} reads the known ones.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/manage-system-users
 */
final readonly class AssignedUser
{
    public const FIELDS = 'id,name,tasks,user_type';

    /**
     * @param  list<string>  $taskValues
     */
    public function __construct(
        public string $id,
        public ?string $name,
        public array $taskValues,
        public ?string $userType = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'id');

        return $id === null ? null : new self($id, Data::string($data, 'name'), Data::strings($data, 'tasks'), Data::string($data, 'user_type'));
    }

    /**
     * @return list<Task>
     */
    public function tasks(): array
    {
        return array_values(array_filter(array_map(Task::tryFrom(...), $this->taskValues)));
    }
}

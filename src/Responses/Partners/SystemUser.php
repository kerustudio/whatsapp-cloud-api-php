<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Partners;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A system user of the business portfolio, such as an `EMPLOYEE` or `ADMIN`.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/manage-system-users
 */
final readonly class SystemUser
{
    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $role,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'id');

        return $id === null ? null : new self($id, Data::string($data, 'name'), Data::string($data, 'role'));
    }
}

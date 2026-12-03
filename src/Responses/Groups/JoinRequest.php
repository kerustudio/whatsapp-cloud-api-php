<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Groups;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Identities;

/**
 * Someone waiting to join a group that requires approval.
 */
final readonly class JoinRequest
{
    public function __construct(
        public string $id,
        public ?User $user,
        public ?DateTimeImmutable $createdAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::string($data, 'join_request_id');

        return $id === null ? null : new self($id, Identities::fromObject($data), Data::time($data, 'creation_timestamp'));
    }
}

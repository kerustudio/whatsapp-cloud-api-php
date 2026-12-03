<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Groups;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * An active group, as listed for the business phone number.
 */
final readonly class GroupSummary
{
    public function __construct(
        public Group $group,
        public ?string $subject,
        public ?DateTimeImmutable $createdAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::string($data, 'id');

        if ($id === null || trim($id) === '') {
            return null;
        }

        return new self(Group::id($id), Data::string($data, 'subject'), Data::time($data, 'created_at'));
    }
}

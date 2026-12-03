<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Groups;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Groups\JoinApprovalMode;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Identities;

/**
 * A group's details. Participants are identified by BSUID, and by phone number and username
 * when Meta has them; your business is not among them.
 */
final readonly class GroupInfo
{
    public const FIELDS = 'subject,description,suspended,creation_timestamp,participants,total_participant_count,join_approval_mode';

    /**
     * @param  list<User>  $participants
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public Group $group,
        public ?string $subject,
        public ?string $description,
        public ?JoinApprovalMode $joinApprovalMode,
        public bool $suspended,
        public ?DateTimeImmutable $createdAt,
        public array $participants,
        public ?int $participantCount,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws UnexpectedResponse when Meta's answer has no group ID
     */
    public static function from(array $data): self
    {
        $id = Data::string($data, 'id');

        if ($id === null || trim($id) === '') {
            throw UnexpectedResponse::missing('group ID', $data);
        }

        return new self(
            Group::id($id),
            Data::string($data, 'subject'),
            Data::string($data, 'description'),
            JoinApprovalMode::tryFrom(Data::string($data, 'join_approval_mode') ?? ''),
            Data::bool($data, 'suspended') || Data::string($data, 'suspended') === 'true',
            Data::time($data, 'creation_timestamp'),
            array_values(array_filter(
                array_map(Identities::fromObject(...), Data::objects($data, 'participants')),
                static fn (?User $user): bool => $user instanceof User,
            )),
            Data::int($data, 'total_participant_count'),
            $data,
        );
    }
}

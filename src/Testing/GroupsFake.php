<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\GroupsContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMedia;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Groups\JoinApprovalMode;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Resources\Groups;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\GroupCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\GroupInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\GroupSummary;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\JoinRequest;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\JoinRequestsResult;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Support\Identities;

/**
 * Keeps groups in memory. Unlike the real API, a created group exists at once, with the ID
 * `fake-group-N`, so tests needn't simulate the creation webhook. People join through
 * {@see addParticipant()} and {@see addJoinRequest()}.
 */
final class GroupsFake implements GroupsContract
{
    /**
     * @var array<string, array{subject: string, description: ?string, mode: JoinApprovalMode, link: string, participants: list<User>, joinRequests: array<string, User>, picture: ?MediaFile}>
     */
    private array $groups = [];

    private int $sequence = 0;

    public function create(string $subject, ?string $description = null, JoinApprovalMode $joinApprovalMode = JoinApprovalMode::AutoApprove): GroupCreation
    {
        $number = ++$this->sequence;

        $this->groups["fake-group-{$number}"] = [
            'subject' => Guard::text(trim($subject), Groups::MAX_SUBJECT_LENGTH, 'group subject'),
            'description' => Guard::optionalText($description, Groups::MAX_DESCRIPTION_LENGTH, 'group description'),
            'mode' => $joinApprovalMode,
            'link' => "https://chat.whatsapp.com/fake-{$number}",
            'participants' => [],
            'joinRequests' => [],
            'picture' => null,
        ];

        return new GroupCreation("fake-request-{$number}");
    }

    /**
     * Every group on one page, whatever the page size.
     *
     * @return Page<GroupSummary>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, Groups::MAX_PAGE_SIZE, 'page size');

        $groups = [];

        foreach ($this->groups as $id => $group) {
            $groups[] = new GroupSummary(Group::id($id), $group['subject'], null);
        }

        return new Page($groups, null, null, false);
    }

    public function retrieve(Group|string $group): GroupInfo
    {
        $id = $this->id($group);
        $stored = $this->find($id);

        return new GroupInfo(
            Group::id($id),
            $stored['subject'],
            $stored['description'],
            $stored['mode'],
            false,
            null,
            $stored['participants'],
            count($stored['participants']),
            [],
        );
    }

    public function update(Group|string $group, ?string $subject = null, ?string $description = null): void
    {
        $id = $this->id($group);
        $this->find($id);

        if ($subject === null && $description === null) {
            throw InvalidRequest::invalid('group update', 'needs a subject or a description');
        }

        if ($subject !== null) {
            $this->groups[$id]['subject'] = Guard::text($subject, Groups::MAX_SUBJECT_LENGTH, 'group subject');
        }

        if ($description !== null) {
            $this->groups[$id]['description'] = Guard::optionalText($description, Groups::MAX_DESCRIPTION_LENGTH, 'group description');
        }
    }

    public function updatePicture(Group|string $group, MediaFile $picture): void
    {
        $id = $this->id($group);
        $this->find($id);

        if ($picture->mimeType !== 'image/jpeg') {
            throw InvalidMedia::groupPicture($picture->mimeType);
        }

        $this->groups[$id]['picture'] = $picture;
    }

    public function delete(Group|string $group): void
    {
        $id = $this->id($group);
        $this->find($id);

        unset($this->groups[$id]);
    }

    public function inviteLink(Group|string $group): string
    {
        return $this->find($this->id($group))['link'];
    }

    public function resetInviteLink(Group|string $group): string
    {
        $id = $this->id($group);
        $this->find($id);

        return $this->groups[$id]['link'] = 'https://chat.whatsapp.com/fake-'.(++$this->sequence);
    }

    public function removeParticipants(Group|string $group, User|Bsuid|string ...$participants): void
    {
        $id = $this->id($group);
        $this->find($id);
        Guard::count($participants, 1, Groups::MAX_PARTICIPANTS_PER_REMOVAL, 'participants to remove');

        $references = array_map(Identities::reference(...), array_values($participants));

        $this->groups[$id]['participants'] = array_values(array_filter(
            $this->groups[$id]['participants'],
            static fn (User $member): bool => ! self::isNamedByAny($member, $references),
        ));
    }

    /**
     * @return Page<JoinRequest>
     */
    public function joinRequests(Group|string $group, ?string $after = null, ?string $before = null): Page
    {
        $requests = [];

        foreach ($this->find($this->id($group))['joinRequests'] as $requestId => $user) {
            $requests[] = new JoinRequest($requestId, $user, null);
        }

        return new Page($requests, null, null, false);
    }

    /**
     * Unknown request IDs fail as they would with Meta, without failing the others.
     */
    public function approveJoinRequests(Group|string $group, string ...$joinRequestIds): JoinRequestsResult
    {
        return $this->settle($this->id($group), array_values($joinRequestIds), approve: true);
    }

    public function rejectJoinRequests(Group|string $group, string ...$joinRequestIds): JoinRequestsResult
    {
        return $this->settle($this->id($group), array_values($joinRequestIds), approve: false);
    }

    /**
     * Adds someone as if they had joined through the invite link.
     */
    public function addParticipant(Group|string $group, User $user): void
    {
        $id = $this->id($group);
        $this->find($id);

        $this->groups[$id]['participants'][] = $user;
    }

    /**
     * Adds a request to join, as if someone had asked through the invite link. Returns its ID.
     */
    public function addJoinRequest(Group|string $group, User $user): string
    {
        $id = $this->id($group);
        $this->find($id);
        $requestId = 'fake-join-request-'.(++$this->sequence);

        $this->groups[$id]['joinRequests'][$requestId] = $user;

        return $requestId;
    }

    /**
     * @param  list<string>  $joinRequestIds
     */
    private function settle(string $id, array $joinRequestIds, bool $approve): JoinRequestsResult
    {
        $this->find($id);

        if ($joinRequestIds === []) {
            throw InvalidRequest::invalid('join request list', 'is empty');
        }

        $succeeded = [];
        $failed = [];

        foreach ($joinRequestIds as $requestId) {
            $user = $this->groups[$id]['joinRequests'][$requestId] ?? null;

            if (! $user instanceof User) {
                $failed[$requestId] = [new ReportedError(100, 'Invalid parameter', 'Unknown join request', null, [])];

                continue;
            }

            unset($this->groups[$id]['joinRequests'][$requestId]);
            $succeeded[] = $requestId;

            if ($approve) {
                $this->groups[$id]['participants'][] = $user;
            }
        }

        return new JoinRequestsResult($succeeded, $failed, []);
    }

    /**
     * @return array{subject: string, description: ?string, mode: JoinApprovalMode, link: string, participants: list<User>, joinRequests: array<string, User>, picture: ?MediaFile}
     */
    private function find(string $id): array
    {
        return $this->groups[$id] ?? throw FakeErrors::unknownObject($id);
    }

    /**
     * @param  list<array{user: string}|array{user_id: string}>  $references
     */
    private static function isNamedByAny(User $member, array $references): bool
    {
        foreach ($references as $reference) {
            if (self::isNamedBy($member, $reference)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a removal entry, `user` with a phone number or `user_id` with a BSUID, names the member.
     *
     * @param  array{user: string}|array{user_id: string}  $reference
     */
    private static function isNamedBy(User $member, array $reference): bool
    {
        if (isset($reference['user'])) {
            return $member->phone === $reference['user'];
        }

        return $member->userId?->value === $reference['user_id'] || $member->parentUserId?->value === $reference['user_id'];
    }

    private function id(Group|string $group): string
    {
        return ($group instanceof Group ? $group : Group::id($group))->id;
    }
}

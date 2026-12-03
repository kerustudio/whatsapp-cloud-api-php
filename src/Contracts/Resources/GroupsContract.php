<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Groups\JoinApprovalMode;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Media\MediaFile;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\GroupCreation;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\GroupInfo;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\GroupSummary;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\JoinRequest;
use KeruStudio\WhatsAppCloudApi\Responses\Groups\JoinRequestsResult;
use KeruStudio\WhatsAppCloudApi\Responses\Page;

interface GroupsContract
{
    public function create(string $subject, ?string $description = null, JoinApprovalMode $joinApprovalMode = JoinApprovalMode::AutoApprove): GroupCreation;

    /**
     * @return Page<GroupSummary>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function retrieve(Group|string $group): GroupInfo;

    public function update(Group|string $group, ?string $subject = null, ?string $description = null): void;

    public function updatePicture(Group|string $group, MediaFile $picture): void;

    public function delete(Group|string $group): void;

    public function inviteLink(Group|string $group): string;

    public function resetInviteLink(Group|string $group): string;

    public function removeParticipants(Group|string $group, User|Bsuid|string ...$participants): void;

    /**
     * @return Page<JoinRequest>
     */
    public function joinRequests(Group|string $group, ?string $after = null, ?string $before = null): Page;

    public function approveJoinRequests(Group|string $group, string ...$joinRequestIds): JoinRequestsResult;

    public function rejectJoinRequests(Group|string $group, string ...$joinRequestIds): JoinRequestsResult;
}

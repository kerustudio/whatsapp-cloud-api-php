<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\GroupsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMedia;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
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
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Support\Identities;
use KeruStudio\WhatsAppCloudApi\Transporters\Multipart;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * Creates and manages groups of up to 8 participants. Groups are invite-only, since Meta
 * offers no way to add people directly, so people join through the invite link. Most
 * changes are confirmed by webhook rather than in the response.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/groups/reference
 */
final readonly class Groups implements GroupsContract
{
    public const MAX_SUBJECT_LENGTH = 128;

    public const MAX_DESCRIPTION_LENGTH = 2048;

    public const MAX_PARTICIPANTS_PER_REMOVAL = 8;

    public const MAX_PAGE_SIZE = 1024;

    private const INVITE_LINK_PREFIX = 'https://chat.whatsapp.com/';

    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    /**
     * Asks Meta to create a group. Its ID and invite link come in a `group_lifecycle_update`
     * webhook with the returned request ID.
     */
    public function create(string $subject, ?string $description = null, JoinApprovalMode $joinApprovalMode = JoinApprovalMode::AutoApprove): GroupCreation
    {
        $body = [
            'messaging_product' => 'whatsapp',
            'subject' => Guard::text(trim($subject), self::MAX_SUBJECT_LENGTH, 'group subject'),
            'join_approval_mode' => $joinApprovalMode->value,
        ];

        if ($description !== null) {
            $body['description'] = Guard::optionalText($description, self::MAX_DESCRIPTION_LENGTH, 'group description');
        }

        return GroupCreation::from($this->transporter->request(Payload::post($this->phoneNumberId.'/groups', $body)));
    }

    /**
     * @return Page<GroupSummary>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PAGE_SIZE, 'page size');

        $data = $this->transporter->request(Payload::get($this->phoneNumberId.'/groups', Page::query($limit, $after, $before)));

        return Page::from($data, Data::objects(Data::object($data, 'data'), 'groups'), GroupSummary::from(...));
    }

    public function retrieve(Group|string $group): GroupInfo
    {
        return GroupInfo::from($this->transporter->request(Payload::get($this->id($group), ['fields' => GroupInfo::FIELDS])));
    }

    /**
     * Changes the subject, the description, or both. Confirmed by a `group_settings_update`
     * webhook, which reports each change separately.
     */
    public function update(Group|string $group, ?string $subject = null, ?string $description = null): void
    {
        if ($subject === null && $description === null) {
            throw InvalidRequest::invalid('group update', 'needs a subject or a description');
        }

        $body = ['messaging_product' => 'whatsapp'];

        if ($subject !== null) {
            $body['subject'] = Guard::text($subject, self::MAX_SUBJECT_LENGTH, 'group subject');
        }

        if ($description !== null) {
            $body['description'] = Guard::optionalText($description, self::MAX_DESCRIPTION_LENGTH, 'group description');
        }

        $this->transporter->request(Payload::post($this->id($group), $body));
    }

    /**
     * Sets the group's picture: a square JPEG of at least 192×192 pixels and at most 5 MB.
     */
    public function updatePicture(Group|string $group, MediaFile $picture): void
    {
        if ($picture->mimeType !== 'image/jpeg') {
            throw InvalidMedia::groupPicture($picture->mimeType);
        }

        $multipart = new Multipart(['messaging_product' => 'whatsapp'], ['file' => $picture]);

        $this->transporter->request(Payload::upload($this->id($group), $multipart));
    }

    /**
     * Deletes the group and removes everyone in it, your business included.
     */
    public function delete(Group|string $group): void
    {
        $this->transporter->request(Payload::delete($this->id($group)));
    }

    public function inviteLink(Group|string $group): string
    {
        return $this->link($this->transporter->request(Payload::get($this->id($group).'/invite_link')));
    }

    /**
     * Replaces the invite link. Every earlier link stops working.
     */
    public function resetInviteLink(Group|string $group): string
    {
        return $this->link($this->transporter->request(Payload::post($this->id($group).'/invite_link', ['messaging_product' => 'whatsapp'])));
    }

    /**
     * Removes up to 8 participants, who then can't rejoin through the invite link.
     */
    public function removeParticipants(Group|string $group, User|Bsuid|string ...$participants): void
    {
        Guard::count($participants, 1, self::MAX_PARTICIPANTS_PER_REMOVAL, 'participants to remove');

        $this->transporter->request(Payload::delete($this->id($group).'/participants', body: [
            'messaging_product' => 'whatsapp',
            'participants' => array_values(array_map(Identities::reference(...), $participants)),
        ]));
    }

    /**
     * @return Page<JoinRequest>
     */
    public function joinRequests(Group|string $group, ?string $after = null, ?string $before = null): Page
    {
        $data = $this->transporter->request(Payload::get($this->id($group).'/join_requests', Page::query(null, $after, $before)));

        return Page::from($data, Data::objects($data, 'data'), JoinRequest::from(...));
    }

    public function approveJoinRequests(Group|string $group, string ...$joinRequestIds): JoinRequestsResult
    {
        $data = $this->transporter->request(Payload::post($this->id($group).'/join_requests', $this->joinRequestsBody($joinRequestIds)));

        return JoinRequestsResult::from($data, 'approved_join_requests');
    }

    /**
     * Rejected users see the request-to-join button again and may ask once more.
     */
    public function rejectJoinRequests(Group|string $group, string ...$joinRequestIds): JoinRequestsResult
    {
        $data = $this->transporter->request(Payload::delete($this->id($group).'/join_requests', body: $this->joinRequestsBody($joinRequestIds)));

        return JoinRequestsResult::from($data, 'rejected_join_requests');
    }

    private function id(Group|string $group): string
    {
        return ($group instanceof Group ? $group : Group::id($group))->id;
    }

    /**
     * @param  array<array-key, string>  $ids
     * @return array{messaging_product: string, join_requests: list<string>}
     */
    private function joinRequestsBody(array $ids): array
    {
        if ($ids === []) {
            throw InvalidRequest::invalid('join request list', 'is empty');
        }

        foreach ($ids as $id) {
            if (trim($id) === '') {
                throw InvalidRequest::empty('join request ID');
            }
        }

        return ['messaging_product' => 'whatsapp', 'join_requests' => array_values($ids)];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function link(array $data): string
    {
        $link = Data::string($data, 'invite_link');

        if ($link === null || ! str_starts_with($link, self::INVITE_LINK_PREFIX)) {
            throw UnexpectedResponse::missing('invite link', $data);
        }

        return $link;
    }
}

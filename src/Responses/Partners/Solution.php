<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Partners;

use KeruStudio\WhatsAppCloudApi\Partners\SolutionPendingRequest;
use KeruStudio\WhatsAppCloudApi\Partners\SolutionStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A multi-partner solution: its status, any request awaiting an answer, its owner app and the
 * permissions of each side. Statuses stay as sent, and {@see status()} and
 * {@see pendingRequest()} read the known ones.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/multi-partner-solutions
 */
final readonly class Solution
{
    public const FIELDS = 'id,name,status,status_for_pending_request,owner_app,owner_permissions';

    public const DETAIL_FIELDS = self::FIELDS.',partners{partner_permissions,partner_app}';

    /**
     * @param  list<string>  $ownerPermissions
     * @param  list<SolutionPartner>  $partners
     */
    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $statusValue,
        public ?string $pendingRequestValue = null,
        public ?string $ownerAppId = null,
        public array $ownerPermissions = [],
        public array $partners = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'id');

        if ($id === null) {
            return null;
        }

        return new self(
            $id,
            Data::string($data, 'name'),
            Data::string($data, 'status'),
            Data::string($data, 'status_for_pending_request'),
            Data::id(Data::object($data, 'owner_app'), 'id'),
            Data::strings($data, 'owner_permissions'),
            array_map(SolutionPartner::from(...), Data::objects(Data::object($data, 'partners'), 'data')),
        );
    }

    public function status(): ?SolutionStatus
    {
        return SolutionStatus::tryFrom($this->statusValue ?? '');
    }

    public function pendingRequest(): ?SolutionPendingRequest
    {
        return SolutionPendingRequest::tryFrom($this->pendingRequestValue ?? '');
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Groups;

use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Meta accepted the request to create a group. The group ID and invite link arrive later
 * in a `group_lifecycle_update` webhook carrying the same request ID.
 */
final readonly class GroupCreation
{
    public function __construct(public string $requestId) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws UnexpectedResponse when Meta's answer has no request ID
     */
    public static function from(array $data): self
    {
        return new self(Data::string($data, 'request_id') ?? throw UnexpectedResponse::missing('request ID', $data));
    }
}

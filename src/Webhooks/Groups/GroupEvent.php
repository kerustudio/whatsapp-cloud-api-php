<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Groups;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Fingerprint;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * Something that happened to a group: created, deleted, joined, left, changed or suspended.
 * Events that answer one of your requests carry its request ID. Failed ones carry errors.
 * Each keeps its `type`, such as `group_participants_remove`, and the event as Meta sent it.
 */
abstract class GroupEvent implements Update
{
    public readonly string $type;

    public readonly ?Group $group;

    public readonly ?DateTimeImmutable $at;

    public readonly ?string $requestId;

    /** @var list<ReportedError> */
    public readonly array $errors;

    /** @var array<string, mixed> */
    public readonly array $raw;

    public function __construct(GroupEnvelope $envelope)
    {
        $this->type = $envelope->type;
        $this->group = $envelope->group;
        $this->at = $envelope->at;
        $this->requestId = $envelope->requestId;
        $this->errors = $envelope->errors;
        $this->raw = $envelope->raw;
    }

    public function failed(): bool
    {
        return $this->errors !== [];
    }

    public function dedupeKey(): string
    {
        return 'group:'.Fingerprint::of($this->raw);
    }
}

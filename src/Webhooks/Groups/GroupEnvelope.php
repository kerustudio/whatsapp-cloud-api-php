<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Groups;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;

/**
 * The fields every group event shares.
 *
 * @internal
 */
final readonly class GroupEnvelope
{
    /**
     * @param  list<ReportedError>  $errors
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $type,
        public ?Group $group,
        public ?DateTimeImmutable $at,
        public ?string $requestId,
        public array $errors,
        public array $raw,
    ) {}
}

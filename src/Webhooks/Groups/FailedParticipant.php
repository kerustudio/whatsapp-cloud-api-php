<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Groups;

use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;

/**
 * A participant Meta couldn't remove, named as you sent them.
 */
final readonly class FailedParticipant
{
    /**
     * @param  list<ReportedError>  $errors
     */
    public function __construct(
        public ?string $input,
        public ?User $user,
        public array $errors,
    ) {}
}

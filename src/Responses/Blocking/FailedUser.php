<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Blocking;

use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;

/**
 * A user Meta couldn't block or unblock, named as you sent them, with the reasons.
 */
final readonly class FailedUser
{
    /**
     * @param  list<ReportedError>  $errors
     */
    public function __construct(
        public ?string $input,
        public array $errors,
    ) {}
}

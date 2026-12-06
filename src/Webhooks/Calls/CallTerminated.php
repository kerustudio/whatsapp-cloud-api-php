<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Calls;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Calling\CallDirection;
use KeruStudio\WhatsAppCloudApi\Calling\CallOutcome;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;

/**
 * A call that ended. Answered calls have a start, an end and a duration in seconds, and failed
 * calls their errors.
 */
final class CallTerminated extends CallEvent
{
    public const EVENT = 'terminate';

    /**
     * @param  array<string, mixed>  $raw
     * @param  list<ReportedError>  $errors
     */
    public function __construct(
        string $id,
        ?User $user,
        ?CallDirection $direction,
        ?DateTimeImmutable $at,
        array $raw,
        public readonly ?CallOutcome $outcome,
        public readonly ?DateTimeImmutable $startedAt,
        public readonly ?DateTimeImmutable $endedAt,
        public readonly ?int $duration,
        public readonly ?string $callbackData,
        public readonly ?string $ctaPayload,
        public readonly ?string $deeplinkPayload,
        public readonly array $errors,
    ) {
        parent::__construct($id, $user, $direction, $at, $raw);
    }

    public function event(): string
    {
        return self::EVENT;
    }

    public function wasAnswered(): bool
    {
        return $this->startedAt instanceof DateTimeImmutable;
    }
}

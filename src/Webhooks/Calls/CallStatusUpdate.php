<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Calls;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Calling\CallDirection;
use KeruStudio\WhatsAppCloudApi\Calling\CallStatus;
use KeruStudio\WhatsAppCloudApi\Identity\User;

/**
 * How a call you placed is going: ringing, accepted or rejected.
 */
final class CallStatusUpdate extends CallEvent
{
    public const TYPE = 'call';

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        string $id,
        ?User $user,
        ?DateTimeImmutable $at,
        array $raw,
        public readonly CallStatus $status,
        public readonly ?string $callbackData,
    ) {
        parent::__construct($id, $user, CallDirection::BusinessInitiated, $at, $raw);
    }

    public function event(): string
    {
        return 'status:'.$this->status->value;
    }
}

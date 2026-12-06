<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Calls;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Calling\CallDirection;
use KeruStudio\WhatsAppCloudApi\Calling\Sdp;
use KeruStudio\WhatsAppCloudApi\Identity\User;

/**
 * A call being set up, with the user's offer for their calls or their answer for the
 * business's. The payloads come from the call button or link the user tapped.
 */
final class CallConnected extends CallEvent
{
    public const EVENT = 'connect';

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        string $id,
        ?User $user,
        ?CallDirection $direction,
        ?DateTimeImmutable $at,
        array $raw,
        public readonly ?Sdp $session,
        public readonly ?string $ctaPayload,
        public readonly ?string $deeplinkPayload,
    ) {
        parent::__construct($id, $user, $direction, $at, $raw);
    }

    public function event(): string
    {
        return self::EVENT;
    }
}

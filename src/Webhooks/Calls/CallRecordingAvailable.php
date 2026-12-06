<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Calls;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ReceivedMedia;

/**
 * A call's recording, downloadable for 7 days.
 */
final class CallRecordingAvailable extends CallEvent
{
    public const EVENT = 'call_recording_available';

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        string $id,
        ?User $user,
        ?DateTimeImmutable $at,
        array $raw,
        public readonly ReceivedMedia $recording,
    ) {
        parent::__construct($id, $user, null, $at, $raw);
    }

    public function event(): string
    {
        return self::EVENT;
    }
}

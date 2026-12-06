<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Calls;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Calling\Transcript;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\ReceivedMedia;

/**
 * A call's transcript, as a JSON document {@see Transcript} reads.
 */
final class CallTranscriptionAvailable extends CallEvent
{
    public const EVENT = 'call_transcription_available';

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        string $id,
        ?User $user,
        ?DateTimeImmutable $at,
        array $raw,
        public readonly ReceivedMedia $transcript,
    ) {
        parent::__construct($id, $user, null, $at, $raw);
    }

    public function event(): string
    {
        return self::EVENT;
    }
}

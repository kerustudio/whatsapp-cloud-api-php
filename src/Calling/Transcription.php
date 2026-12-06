<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use KeruStudio\WhatsAppCloudApi\Calling\Concerns\AnnouncedToParticipants;

/**
 * Transcription of a call, announced to both participants first.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/call-transcription
 */
final readonly class Transcription
{
    use AnnouncedToParticipants;

    private const FEATURE = 'transcription';
}

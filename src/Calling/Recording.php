<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use KeruStudio\WhatsAppCloudApi\Calling\Concerns\AnnouncedToParticipants;

/**
 * Recording of a call, announced to both participants first. Recordings can be downloaded
 * for 7 days.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/call-recording
 */
final readonly class Recording
{
    use AnnouncedToParticipants;

    private const FEATURE = 'recording';
}

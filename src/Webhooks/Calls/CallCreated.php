<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Calls;

/**
 * A SIP call attempt. Its signalling goes through the SIP server, so it has no session.
 */
final class CallCreated extends CallEvent
{
    public const EVENT = 'call_created';

    public function event(): string
    {
        return self::EVENT;
    }
}

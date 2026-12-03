<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows;

/**
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/lifecycle
 */
enum FlowStatus: string
{
    /**
     * Still being built: sendable only with `mode: draft`, and deletable.
     */
    case Draft = 'DRAFT';

    case Published = 'PUBLISHED';

    /**
     * Retired: cannot be sent or opened, nor restored.
     */
    case Deprecated = 'DEPRECATED';

    /**
     * The endpoint is unhealthy: cannot be sent or opened until it is fixed.
     */
    case Blocked = 'BLOCKED';

    /**
     * The endpoint is unhealthy: opens, but only 10 messages an hour can be sent.
     */
    case Throttled = 'THROTTLED';
}

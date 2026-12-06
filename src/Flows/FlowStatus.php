<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows;

/**
 * Where a flow is in its lifecycle. A draft is sent only with `mode: draft`, and can be
 * deleted. A deprecated flow can't be sent, opened or restored. A blocked flow's endpoint is
 * unhealthy, so it can't be sent or opened until the endpoint is fixed. A throttled flow's
 * endpoint is unhealthy too, so it opens, but only 10 messages an hour can be sent.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/lifecycle
 */
enum FlowStatus: string
{
    case Draft = 'DRAFT';
    case Published = 'PUBLISHED';
    case Deprecated = 'DEPRECATED';
    case Blocked = 'BLOCKED';
    case Throttled = 'THROTTLED';
}

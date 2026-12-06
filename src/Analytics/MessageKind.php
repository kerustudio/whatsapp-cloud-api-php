<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Analytics;

/**
 * The messages counted by messaging analytics: templates sent to users, other messages sent to
 * users, or messages users sent the business.
 */
enum MessageKind: int
{
    case Template = 0;
    case NonTemplate = 2;
    case Incoming = 100;
}

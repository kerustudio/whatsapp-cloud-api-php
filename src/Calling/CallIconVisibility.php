<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

/**
 * Whether the call icon shows in the chat and business profile. Call buttons work either way.
 */
enum CallIconVisibility: string
{
    case Default = 'DEFAULT';
    case DisableAll = 'DISABLE_ALL';
}

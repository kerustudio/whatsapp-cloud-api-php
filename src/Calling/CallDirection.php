<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

enum CallDirection: string
{
    case BusinessInitiated = 'BUSINESS_INITIATED';
    case UserInitiated = 'USER_INITIATED';
}

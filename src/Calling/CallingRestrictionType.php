<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

enum CallingRestrictionType: string
{
    case BusinessInitiated = 'RESTRICTED_BUSINESS_INITIATED_CALLING';
    case UserInitiated = 'RESTRICTED_USER_INITIATED_CALLING';
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Identity;

enum RecipientType: string
{
    case Individual = 'individual';
    case Group = 'group';
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\Calling\CallPermissionInfo;

interface CallPermissionsContract
{
    public function retrieve(User|Bsuid|string $user): CallPermissionInfo;
}

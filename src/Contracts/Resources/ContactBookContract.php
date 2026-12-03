<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;

interface ContactBookContract
{
    public function has(Bsuid|string $userId): bool;

    public function delete(Bsuid|string $userId): bool;
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\Blocking\BlockResult;
use KeruStudio\WhatsAppCloudApi\Responses\Page;

interface BlockedUsersContract
{
    public function block(User|Bsuid|string ...$users): BlockResult;

    public function unblock(User|Bsuid|string ...$users): BlockResult;

    /**
     * @return Page<User>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page;
}

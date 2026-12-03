<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Responses\Username\BusinessUsername;

interface BusinessUsernamesContract
{
    public function current(): BusinessUsername;

    public function request(string $username, bool $transfer = false): BusinessUsername;

    /**
     * @return list<string>
     */
    public function suggestions(): array;

    public function delete(): bool;
}

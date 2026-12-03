<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BlockedUsersContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\BusinessUsernamesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\ContactBookContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\GroupsContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MediaContract;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MessagesContract;

interface ClientContract
{
    public function messages(): MessagesContract;

    public function media(): MediaContract;

    public function groups(): GroupsContract;

    public function blockedUsers(): BlockedUsersContract;

    public function username(): BusinessUsernamesContract;

    public function contactBook(): ContactBookContract;

    public function phoneNumberId(): string;
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi;

use KeruStudio\WhatsAppCloudApi\Contracts\ClientContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Resources\BlockedUsers;
use KeruStudio\WhatsAppCloudApi\Resources\BusinessUsernames;
use KeruStudio\WhatsAppCloudApi\Resources\ContactBook;
use KeruStudio\WhatsAppCloudApi\Resources\Groups;
use KeruStudio\WhatsAppCloudApi\Resources\Media;
use KeruStudio\WhatsAppCloudApi\Resources\Messages;

final readonly class Client implements ClientContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
        private ?string $businessAccountId = null,
    ) {}

    public function messages(): Messages
    {
        return new Messages($this->transporter, $this->phoneNumberId);
    }

    public function media(): Media
    {
        return new Media($this->transporter, $this->phoneNumberId);
    }

    public function groups(): Groups
    {
        return new Groups($this->transporter, $this->phoneNumberId);
    }

    public function blockedUsers(): BlockedUsers
    {
        return new BlockedUsers($this->transporter, $this->phoneNumberId);
    }

    public function username(): BusinessUsernames
    {
        return new BusinessUsernames($this->transporter, $this->phoneNumberId);
    }

    public function contactBook(): ContactBook
    {
        return new ContactBook($this->transporter, $this->phoneNumberId);
    }

    public function phoneNumberId(): string
    {
        return $this->phoneNumberId;
    }

    public function businessAccountId(): ?string
    {
        return $this->businessAccountId;
    }
}

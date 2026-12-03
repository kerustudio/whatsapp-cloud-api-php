<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi;

use KeruStudio\WhatsAppCloudApi\Contracts\ClientContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidConfiguration;
use KeruStudio\WhatsAppCloudApi\Resources\BlockedUsers;
use KeruStudio\WhatsAppCloudApi\Resources\BusinessUsernames;
use KeruStudio\WhatsAppCloudApi\Resources\ContactBook;
use KeruStudio\WhatsAppCloudApi\Resources\Flows;
use KeruStudio\WhatsAppCloudApi\Resources\Groups;
use KeruStudio\WhatsAppCloudApi\Resources\Media;
use KeruStudio\WhatsAppCloudApi\Resources\Messages;
use KeruStudio\WhatsAppCloudApi\Resources\Templates;
use KeruStudio\WhatsAppCloudApi\Resources\Uploads;

final readonly class Client implements ClientContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
        private ?string $businessAccountId = null,
        private ?string $appId = null,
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

    /**
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function templates(): Templates
    {
        return new Templates($this->transporter, $this->businessAccountId ?? throw InvalidConfiguration::businessAccountRequired('Templates'));
    }

    /**
     * @throws InvalidConfiguration when the client has no WhatsApp Business Account ID
     */
    public function flows(): Flows
    {
        return new Flows($this->transporter, $this->businessAccountId ?? throw InvalidConfiguration::businessAccountRequired('Flows'));
    }

    /**
     * @throws InvalidConfiguration when the client has no Meta app ID
     */
    public function uploads(): Uploads
    {
        return new Uploads($this->transporter, $this->appId ?? throw InvalidConfiguration::appIdRequired());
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

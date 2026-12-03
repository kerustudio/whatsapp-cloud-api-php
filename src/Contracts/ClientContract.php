<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MessagesContract;

interface ClientContract
{
    public function messages(): MessagesContract;

    public function phoneNumberId(): string;
}

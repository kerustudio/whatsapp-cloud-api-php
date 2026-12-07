<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Responses\Partners\TokenDetails;

interface EmbeddedSignupContract
{
    public function exchangeCode(string $code): string;

    public function debugToken(string $token): TokenDetails;
}

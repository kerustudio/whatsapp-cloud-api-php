<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\PhoneNumbers\BusinessProfileUpdate;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\BusinessProfileInfo;

interface BusinessProfileContract
{
    public function retrieve(): BusinessProfileInfo;

    public function update(BusinessProfileUpdate $changes): void;
}

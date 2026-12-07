<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\PhoneNumbers\OfficialBusinessApplication;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\OfficialBusinessAccountStatus;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\OfficialBusinessApplicationResult;

interface OfficialBusinessAccountContract
{
    public function status(): OfficialBusinessAccountStatus;

    public function apply(OfficialBusinessApplication $application): OfficialBusinessApplicationResult;
}

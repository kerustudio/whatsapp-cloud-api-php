<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\PhoneNumbers\PhoneNumberInfo;

interface PhoneNumbersContract
{
    /**
     * @return Page<PhoneNumberInfo>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page;
}

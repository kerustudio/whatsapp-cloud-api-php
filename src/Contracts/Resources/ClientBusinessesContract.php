<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Responses\Partners\BusinessReference;

interface ClientBusinessesContract
{
    /**
     * @return Page<BusinessReference>
     */
    public function list(?int $limit = null, ?string $after = null, ?string $before = null): Page;

    public function onboardToMarketingMessagesLite(string $businessId, ?string $solutionId = null): string;
}

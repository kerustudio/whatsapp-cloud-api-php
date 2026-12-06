<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Concerns;

use KeruStudio\WhatsAppCloudApi\Webhooks\Metadata;

/**
 * @property-read Metadata $metadata
 */
trait BelongsToPhoneNumber
{
    public function phoneNumberId(): ?string
    {
        return $this->metadata->phoneNumberId;
    }
}

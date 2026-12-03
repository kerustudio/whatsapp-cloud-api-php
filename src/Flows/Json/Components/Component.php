<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use JsonSerializable;

/**
 * A building block of a screen, named after its Flow JSON `type`.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/components
 */
interface Component extends JsonSerializable
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}

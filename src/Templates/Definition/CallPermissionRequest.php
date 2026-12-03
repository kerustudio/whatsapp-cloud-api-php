<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;

/**
 * Lets the user allow or decline your calls, for marketing and utility templates. It
 * stands beside the body, header and footer, without buttons.
 *
 * @internal added with {@see Concerns\BuildsComponents::callPermissionRequest()}
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/utility-templates/utility-call-permission-request-templates
 */
final readonly class CallPermissionRequest implements Component
{
    public function type(): string
    {
        return 'CALL_PERMISSION_REQUEST';
    }

    public function parameterFormat(): ?ParameterFormat
    {
        return null;
    }

    public function toArray(): array
    {
        return ['type' => 'call_permission_request'];
    }
}

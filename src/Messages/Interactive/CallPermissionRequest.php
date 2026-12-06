<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

/**
 * Asks the user for permission to call them, within a customer service window. Outside one, a
 * call permission request template asks instead. The body is optional but gives the user
 * context. Meta allows no header or footer. At most 1 request a day and 2 a week go to each
 * user.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/user-call-permissions
 */
final class CallPermissionRequest extends InteractiveMessage
{
    protected function interactiveType(): string
    {
        return 'call_permission_request';
    }

    protected function requiresBody(): bool
    {
        return false;
    }

    protected function action(): array
    {
        return ['name' => 'call_permission_request'];
    }
}

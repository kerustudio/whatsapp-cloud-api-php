<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

/**
 * Asks the user to share their phone number, for users who message through a username.
 * Their number arrives in a contacts webhook if they tap the button.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-scoped-user-ids#requesting-phone-numbers-from-users
 */
final class ContactInfoRequest extends InteractiveMessage
{
    protected function interactiveType(): string
    {
        return 'request_contact_info';
    }

    protected function action(): array
    {
        return ['name' => 'request_contact_info'];
    }
}

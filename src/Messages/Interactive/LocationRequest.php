<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

/**
 * Asks the user to share their location with a Send location button.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/location-request-messages
 */
final class LocationRequest extends InteractiveMessage
{
    protected function interactiveType(): string
    {
        return 'location_request_message';
    }

    protected function action(): array
    {
        return ['name' => 'send_location'];
    }
}

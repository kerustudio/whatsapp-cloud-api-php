<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Exceptions;

use InvalidArgumentException;
use KeruStudio\WhatsAppCloudApi\Messages\Message;

/**
 * Groups accept text, media and text or media templates only: no interactive messages.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/groups/groups-messaging
 */
final class UnsupportedInGroups extends InvalidArgumentException implements WhatsAppException
{
    public static function message(Message $message): self
    {
        return new self(sprintf('WhatsApp groups don\'t accept %s messages. Groups take text, media and text or media templates.', $message->describe()));
    }
}

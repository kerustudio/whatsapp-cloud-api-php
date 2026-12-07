<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\MessageHistory;

/**
 * A delivery status in a message's history.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/message-history/whatsapp-business-message-history-events-api
 */
enum DeliveryStatus: string
{
    case Accepted = 'ACCEPTED';
    case Sent = 'SENT';
    case Delivered = 'DELIVERED';
    case Read = 'READ';
    case Error = 'ERROR';
}

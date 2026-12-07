<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\MessageHistory;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A sent message's history: the delivery statuses it went through and the webhooks sent for
 * them.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/message-history/whatsapp-business-message-history-events-api
 */
final readonly class MessageHistoryEntry
{
    public const FIELDS = 'id,message_id,events{delivery_status,webhook_update_state,timestamp,application,webhook_uri,error_description}';

    /**
     * @param  list<MessageHistoryEvent>  $events
     */
    public function __construct(
        public string $id,
        public ?string $messageId,
        public array $events = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'id');

        if ($id === null) {
            return null;
        }

        return new self($id, Data::string($data, 'message_id'), array_map(MessageHistoryEvent::from(...), Data::objects(Data::object($data, 'events'), 'data')));
    }
}

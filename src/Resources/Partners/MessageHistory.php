<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources\Partners;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MessageHistoryContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\MessageHistory\DeliveryStatus;
use KeruStudio\WhatsAppCloudApi\Responses\MessageHistory\MessageHistoryEntry;
use KeruStudio\WhatsAppCloudApi\Responses\MessageHistory\MessageHistoryEvent;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

/**
 * The delivery history of a phone number's sent messages, with the webhooks each status sent
 * to each app.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/message-history/whatsapp-business-message-history-events-api
 */
final readonly class MessageHistory implements MessageHistoryContract
{
    public const MAX_PER_PAGE = 100;

    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    /**
     * Every sent message's history, or one message's by its WhatsApp message ID.
     *
     * @return Page<MessageHistoryEntry>
     */
    public function list(?string $messageId = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get($this->phoneNumberId.'/message_history', array_filter([
            'fields' => MessageHistoryEntry::FIELDS,
            'message_id' => $messageId,
            ...Page::query($limit, $after, $before),
        ], static fn (int|string|null $value): bool => $value !== null)));

        return Page::from($data, Data::objects($data, 'data'), MessageHistoryEntry::from(...));
    }

    /**
     * @return Page<MessageHistoryEvent>
     */
    public function events(string $historyId, ?DeliveryStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, self::MAX_PER_PAGE, 'page size');

        $data = $this->transporter->request(Payload::get(Guard::filled($historyId, 'message history ID').'/events', array_filter([
            'fields' => 'node{'.MessageHistoryEvent::FIELDS.'}',
            'delivery_status' => $status?->value,
            ...Page::query($limit, $after, $before),
        ], static fn (int|string|null $value): bool => $value !== null)));

        return Page::from($data, Data::objects($data, 'data'), MessageHistoryEvent::from(...));
    }
}

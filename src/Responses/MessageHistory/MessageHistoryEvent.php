<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\MessageHistory;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\MessageHistory\DeliveryStatus;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A delivery status a message went through, and how its webhook to an app fared. Values stay
 * as sent, and {@see DeliveryStatus()} reads the known ones.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/message-history/whatsapp-business-message-history-events-api
 */
final readonly class MessageHistoryEvent
{
    public const FIELDS = 'id,delivery_status,occurrence_timestamp,status_timestamp,error_description,application,webhook_uri,webhook_update_state';

    public function __construct(
        public ?string $id,
        public ?string $deliveryStatusValue,
        public ?DateTimeImmutable $occurredAt,
        public ?string $errorDescription = null,
        public ?string $applicationId = null,
        public ?string $webhookUrl = null,
        public ?string $webhookUpdateState = null,
    ) {}

    /**
     * Reads an event flat, as a history entry nests it, or under `node`, as the events edge
     * returns it.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $node = Data::object($data, 'node');
        $event = $node === [] ? $data : $node;

        return new self(
            Data::id($event, 'id'),
            Data::string($event, 'delivery_status'),
            Data::time($event, 'occurrence_timestamp') ?? Data::time($event, 'timestamp'),
            Data::string($event, 'error_description'),
            Data::id(Data::object($event, 'application'), 'id'),
            Data::string($event, 'webhook_uri'),
            Data::string($event, 'webhook_update_state'),
        );
    }

    public function deliveryStatus(): ?DeliveryStatus
    {
        return DeliveryStatus::tryFrom($this->deliveryStatusValue ?? '');
    }
}

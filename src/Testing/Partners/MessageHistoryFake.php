<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing\Partners;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MessageHistoryContract;
use KeruStudio\WhatsAppCloudApi\MessageHistory\DeliveryStatus;
use KeruStudio\WhatsAppCloudApi\Resources\Partners\MessageHistory;
use KeruStudio\WhatsAppCloudApi\Responses\MessageHistory\MessageHistoryEntry;
use KeruStudio\WhatsAppCloudApi\Responses\MessageHistory\MessageHistoryEvent;
use KeruStudio\WhatsAppCloudApi\Responses\Page;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Testing\FakeErrors;

/**
 * The message histories a test records with {@see record()}, each status a minute after the
 * one before, and each webhook delivered.
 */
final class MessageHistoryFake implements MessageHistoryContract
{
    /** @var array<string, MessageHistoryEntry> */
    private array $entries = [];

    public function record(string $messageId, DeliveryStatus ...$statuses): MessageHistoryEntry
    {
        $id = sprintf('4%014d', count($this->entries) + 1);
        $start = new DateTimeImmutable;
        $events = [];

        foreach (array_values($statuses) as $index => $status) {
            $events[] = new MessageHistoryEvent("{$id}-{$index}", $status->value, $start->modify("+{$index} minutes"), webhookUpdateState: 'SUCCESS');
        }

        return $this->entries[$id] = new MessageHistoryEntry($id, $messageId, $events);
    }

    /**
     * @return Page<MessageHistoryEntry>
     */
    public function list(?string $messageId = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, MessageHistory::MAX_PER_PAGE, 'page size');

        $entries = array_filter($this->entries, static fn (MessageHistoryEntry $entry): bool => $messageId === null || $entry->messageId === $messageId);

        return new Page(array_values($entries), null, null, false);
    }

    /**
     * @return Page<MessageHistoryEvent>
     */
    public function events(string $historyId, ?DeliveryStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page
    {
        Guard::range($limit, 1, MessageHistory::MAX_PER_PAGE, 'page size');
        $entry = $this->entries[Guard::filled($historyId, 'message history ID')] ?? throw FakeErrors::unknownObject($historyId);

        $events = array_filter($entry->events, static fn (MessageHistoryEvent $event): bool => ! $status instanceof DeliveryStatus || $event->deliveryStatus() === $status);

        return new Page(array_values($events), null, null, false);
    }
}

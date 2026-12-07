<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\MessageHistory\DeliveryStatus;
use KeruStudio\WhatsAppCloudApi\Responses\MessageHistory\MessageHistoryEntry;
use KeruStudio\WhatsAppCloudApi\Responses\MessageHistory\MessageHistoryEvent;
use KeruStudio\WhatsAppCloudApi\Responses\Page;

interface MessageHistoryContract
{
    /**
     * @return Page<MessageHistoryEntry>
     */
    public function list(?string $messageId = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page;

    /**
     * @return Page<MessageHistoryEvent>
     */
    public function events(string $historyId, ?DeliveryStatus $status = null, ?int $limit = null, ?string $after = null, ?string $before = null): Page;
}

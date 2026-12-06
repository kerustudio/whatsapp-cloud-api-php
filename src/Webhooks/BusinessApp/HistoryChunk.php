<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp;

use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Fingerprint;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * One part of a WhatsApp Business app chat history sync. Phase 0 covers the day before
 * onboarding, phase 1 up to 90 days before and phase 2 up to 180 days. Chunks may arrive out
 * of order, and progress reaches 100 when the sync is complete. A business that declined to
 * share its history sends a chunk with only errors.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/history
 */
final readonly class HistoryChunk implements Update
{
    public const COMPLETE = 100;

    /**
     * @param  list<HistoryThread>  $threads
     * @param  list<ReportedError>  $errors
     */
    public function __construct(
        public ?int $phase,
        public ?int $chunkOrder,
        public ?int $progress,
        public array $threads,
        public array $errors,
    ) {}

    public function isDeclined(): bool
    {
        return $this->errors !== [];
    }

    public function isComplete(): bool
    {
        return $this->progress === self::COMPLETE;
    }

    public function dedupeKey(): string
    {
        return 'history:'.Fingerprint::of($this);
    }
}

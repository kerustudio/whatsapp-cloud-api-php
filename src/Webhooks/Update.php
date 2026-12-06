<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

/**
 * One thing that happened, as a handler receives it: an incoming message, a message status,
 * a group event, or an account event such as a template status update.
 */
interface Update
{
    /**
     * A key that stays the same each time Meta sends this update again, for skipping updates
     * already handled. Meta retries webhooks for up to 7 days and may send duplicates.
     */
    public function dedupeKey(): string;
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Concerns;

use KeruStudio\WhatsAppCloudApi\Support\Fingerprint;

/**
 * For account events, which carry no ID: the key is the subscription field and a hash of the
 * event, including the time Meta sent it.
 */
trait DedupesByContent
{
    public function dedupeKey(): string
    {
        return self::FIELD.':'.Fingerprint::of($this);
    }
}

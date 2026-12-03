<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

/**
 * A row chosen from an interactive list.
 */
final class ListReply extends IncomingMessage
{
    public function __construct(
        Envelope $envelope,
        public readonly string $rowId,
        public readonly ?string $title,
        public readonly ?string $description,
    ) {
        parent::__construct($envelope);
    }
}

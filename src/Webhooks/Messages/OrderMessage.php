<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

/**
 * A cart the user sent from your catalog.
 */
final class OrderMessage extends IncomingMessage
{
    /**
     * @param  list<array{productRetailerId: ?string, quantity: ?int, itemPrice: ?float, currency: ?string}>  $items
     */
    public function __construct(
        Envelope $envelope,
        public readonly ?string $catalogId,
        public readonly ?string $text,
        public readonly array $items,
    ) {
        parent::__construct($envelope);
    }
}

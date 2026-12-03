<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use KeruStudio\WhatsAppCloudApi\Commerce\DeliveryAddress;

/**
 * The address a user sent from an address message: one they typed, or a saved address you
 * offered, whose ID is then set.
 */
final class AddressReply extends IncomingMessage
{
    public function __construct(
        Envelope $envelope,
        public readonly DeliveryAddress $address,
        public readonly ?string $savedAddressId,
        public readonly ?string $summary,
    ) {
        parent::__construct($envelope);
    }

    public function isSavedAddress(): bool
    {
        return $this->savedAddressId !== null;
    }
}

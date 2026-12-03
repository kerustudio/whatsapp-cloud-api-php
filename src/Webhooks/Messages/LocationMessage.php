<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

final class LocationMessage extends IncomingMessage
{
    public function __construct(
        Envelope $envelope,
        public readonly ?float $latitude,
        public readonly ?float $longitude,
        public readonly ?string $name,
        public readonly ?string $address,
        public readonly ?string $url,
    ) {
        parent::__construct($envelope);
    }
}

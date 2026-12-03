<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A completed flow, or another native flow reply this library doesn't model. The response
 * holds what the flow's complete action sent, including the flow token. Address messages
 * arrive as {@see AddressReply}.
 */
final class FlowReply extends IncomingMessage
{
    /**
     * @param  array<string, mixed>  $response
     */
    public function __construct(
        Envelope $envelope,
        public readonly ?string $name,
        public readonly array $response,
    ) {
        parent::__construct($envelope);
    }

    public function isFlow(): bool
    {
        return $this->name === 'flow';
    }

    public function flowToken(): ?string
    {
        return Data::string($this->response, 'flow_token');
    }
}

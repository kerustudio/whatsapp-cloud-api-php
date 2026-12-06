<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Call signalling through a SIP server instead of the Graph API. Calls of a number with SIP
 * on can't be placed or answered through the Graph API.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/sip
 */
final readonly class Sip
{
    private function __construct(
        public bool $enabled,
        public ?SipServer $server,
        public ?bool $webhooks,
        public ?SrtpKeyExchange $keyExchange,
    ) {}

    public static function enabled(SipServer $server): self
    {
        return new self(true, $server, null, null);
    }

    public static function disabled(): self
    {
        return new self(false, null, null, null);
    }

    /**
     * Reads the `sip` object Meta returns.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $servers = Data::objects($data, 'servers');
        $webhooks = Data::string($data, 'webhook_delivery');

        return new self(
            Data::string($data, 'status') === 'ENABLED',
            $servers === [] ? null : SipServer::from($servers[0]),
            $webhooks === null ? null : $webhooks === 'ENABLED',
            SrtpKeyExchange::tryFrom(Data::string($data, 'srtp_key_exchange_protocol') ?? ''),
        );
    }

    /**
     * Sends call webhooks for SIP calls too.
     */
    public function withWebhooks(bool $enabled = true): self
    {
        return new self($this->enabled, $this->server, $enabled, $this->keyExchange);
    }

    /**
     * The SRTP key exchange protocol. Meta uses DTLS by default.
     */
    public function keyExchange(SrtpKeyExchange $protocol): self
    {
        return new self($this->enabled, $this->server, $this->webhooks, $protocol);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'status' => $this->enabled ? 'ENABLED' : 'DISABLED',
            'webhook_delivery' => $this->webhooks === null ? null : ($this->webhooks ? 'ENABLED' : 'DISABLED'),
            'servers' => $this->server instanceof SipServer ? [$this->server->toArray()] : null,
            'srtp_key_exchange_protocol' => $this->keyExchange?->value,
        ], static fn (mixed $value): bool => $value !== null);
    }
}

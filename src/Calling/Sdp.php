<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * An RFC 8866 session description: the offer that starts a call, or the answer to one.
 */
final readonly class Sdp
{
    private function __construct(
        public string $type,
        public string $sdp,
    ) {}

    public static function offer(string $sdp): self
    {
        return new self('offer', self::filled($sdp));
    }

    public static function answer(string $sdp): self
    {
        return new self('answer', self::filled($sdp));
    }

    /**
     * Reads a webhook's `session` object.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $type = Data::string($data, 'sdp_type');
        $sdp = Data::string($data, 'sdp');

        return $type === null || $sdp === null ? null : new self($type, $sdp);
    }

    public function isOffer(): bool
    {
        return $this->type === 'offer';
    }

    /**
     * @return array{sdp_type: string, sdp: string}
     */
    public function toArray(): array
    {
        return ['sdp_type' => $this->type, 'sdp' => $this->sdp];
    }

    private static function filled(string $sdp): string
    {
        return trim($sdp) === '' ? throw InvalidRequest::empty('SDP') : $sdp;
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Voicemail for user-initiated calls that are rejected or not answered in time. The voicemail
 * arrives as an audio message with the call's ID. Calling must be on.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/call-settings
 */
final readonly class Voicemail
{
    public const MAX_RING_SECONDS = 30;

    private function __construct(
        public bool $enabled,
        public ?string $announcementMediaId,
        public bool $onReject,
        public ?int $ringSeconds,
    ) {}

    /**
     * Voicemail with an announcement uploaded as Ogg Opus audio under 60 seconds.
     */
    public static function announce(string $mediaId): self
    {
        if (trim($mediaId) === '') {
            throw InvalidRequest::empty('voicemail announcement');
        }

        return new self(true, $mediaId, false, null);
    }

    public static function disabled(): self
    {
        return new self(false, null, false, null);
    }

    /**
     * Reads the `voicemail` object Meta returns.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        $triggers = $data['triggers'] ?? [];
        $triggers = is_array($triggers) ? $triggers : [];
        $default = Data::object(Data::object($data, 'audio'), 'default');

        return new self(
            Data::string($data, 'status') === 'ENABLED',
            Data::id($default, 'announcement_media_id'),
            in_array('REJECT', $triggers, true),
            in_array('TIMEOUT', $triggers, true) ? Data::int($default, 'timeout_seconds') : null,
        );
    }

    /**
     * Takes a voicemail when you reject the call.
     */
    public function onReject(): self
    {
        return new self($this->enabled, $this->announcementMediaId, true, $this->ringSeconds);
    }

    /**
     * Takes a voicemail when the call rings for the seconds, up to 30, without an answer.
     */
    public function afterRinging(int $seconds): self
    {
        if ($seconds < 0 || $seconds > self::MAX_RING_SECONDS) {
            throw InvalidRequest::outOfRange('voicemail ring time', $seconds, 0, self::MAX_RING_SECONDS);
        }

        return new self($this->enabled, $this->announcementMediaId, $this->onReject, $seconds);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if (! $this->enabled) {
            return ['status' => 'DISABLED'];
        }

        if (! $this->onReject && $this->ringSeconds === null) {
            throw InvalidRequest::invalid('voicemail', 'needs onReject(), afterRinging() or both');
        }

        $default = ['announcement_media_id' => $this->announcementMediaId];

        if ($this->ringSeconds !== null) {
            $default['timeout_seconds'] = $this->ringSeconds;
        }

        return [
            'status' => 'ENABLED',
            'triggers' => array_values(array_filter([$this->onReject ? 'REJECT' : null, $this->ringSeconds === null ? null : 'TIMEOUT'])),
            'audio' => ['default' => $default],
        ];
    }
}

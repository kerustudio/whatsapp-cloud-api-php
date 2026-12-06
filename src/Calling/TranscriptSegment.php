<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A stretch of a transcript spoken by one participant, timed in seconds from the call's start.
 * Channel 0 is the business and channel 1 the user.
 */
final readonly class TranscriptSegment
{
    public const BUSINESS_CHANNEL = 0;

    /**
     * @param  list<TranscriptWord>  $words
     */
    public function __construct(
        public string $text,
        public ?string $speaker,
        public ?int $channel,
        public ?float $start,
        public ?float $end,
        public ?float $confidence,
        public array $words,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $text = Data::string($data, 'text');

        return $text === null ? null : new self(
            $text,
            Data::string($data, 'speaker'),
            Data::int($data, 'channel'),
            Data::float($data, 'start'),
            Data::float($data, 'end'),
            Data::float($data, 'confidence'),
            array_values(array_filter(array_map(TranscriptWord::from(...), Data::objects($data, 'words')))),
        );
    }

    public function isBusiness(): bool
    {
        return $this->channel === self::BUSINESS_CHANNEL;
    }
}

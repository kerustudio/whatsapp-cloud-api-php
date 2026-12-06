<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A word of a transcript, with its time in seconds from the start of the call.
 */
final readonly class TranscriptWord
{
    public function __construct(
        public string $word,
        public ?float $start,
        public ?float $end,
        public ?float $confidence,
        public ?string $language,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $word = Data::string($data, 'word');

        return $word === null ? null : new self(
            $word,
            Data::float($data, 'start'),
            Data::float($data, 'end'),
            Data::float($data, 'confidence'),
            Data::string($data, 'lang'),
        );
    }
}

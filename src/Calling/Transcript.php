<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A call's transcript, read from the JSON document of a transcription webhook.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/calling/call-transcription
 */
final readonly class Transcript
{
    /**
     * @param  list<TranscriptSegment>  $segments
     */
    public function __construct(
        public string $text,
        public ?string $language,
        public ?float $duration,
        public ?float $confidence,
        public array $segments,
        public ?DateTimeImmutable $processedAt,
    ) {}

    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true);

        return is_array($data) ? self::from($data) : throw UnexpectedResponse::missing('transcript', ['body' => $json]);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function from(array $data): self
    {
        /** @var array<string, mixed> $data */
        $transcript = Data::object($data, 'transcript');
        $processedAt = Data::string(Data::object($data, 'metadata'), 'processed_at');

        return new self(
            Data::string($transcript, 'text') ?? throw UnexpectedResponse::missing('transcript text', $data),
            Data::string($transcript, 'language'),
            Data::float($transcript, 'duration'),
            Data::float($transcript, 'confidence'),
            array_values(array_filter(array_map(TranscriptSegment::from(...), Data::objects($transcript, 'segments')))),
            self::time($processedAt),
        );
    }

    /**
     * What one side said, in order.
     *
     * @return list<TranscriptSegment>
     */
    public function said(bool $byBusiness): array
    {
        return array_values(array_filter($this->segments, static fn (TranscriptSegment $segment): bool => $segment->isBusiness() === $byBusiness));
    }

    private static function time(?string $time): ?DateTimeImmutable
    {
        $parsed = $time === null ? false : DateTimeImmutable::createFromFormat(DATE_RFC3339, $time);

        return $parsed === false ? null : $parsed;
    }
}

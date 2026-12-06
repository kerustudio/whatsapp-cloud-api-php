<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Analytics;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Calling\CallDirection;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The calls made and received in one period, for each breakdown requested, with their
 * approximate cost and average duration in seconds.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/analytics#call-analytics
 */
final readonly class CallDataPoint
{
    public function __construct(
        public ?DateTimeImmutable $start,
        public ?DateTimeImmutable $end,
        public ?string $phoneNumber,
        public ?string $country,
        public ?string $directionValue,
        public ?int $count,
        public ?float $cost,
        public ?int $averageDuration,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::time($data, 'start'),
            Data::time($data, 'end'),
            Data::string($data, 'phone_number'),
            Data::string($data, 'country'),
            Data::string($data, 'direction'),
            Data::int($data, 'count'),
            Data::float($data, 'cost'),
            Data::int($data, 'average_duration'),
        );
    }

    public function direction(): ?CallDirection
    {
        return CallDirection::tryFrom($this->directionValue ?? '');
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Analytics;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * The messages sent and delivered by the account's phone numbers in one period.
 */
final readonly class MessagingDataPoint
{
    public function __construct(
        public ?DateTimeImmutable $start,
        public ?DateTimeImmutable $end,
        public ?int $sent,
        public ?int $delivered,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(Data::time($data, 'start'), Data::time($data, 'end'), Data::int($data, 'sent'), Data::int($data, 'delivered'));
    }
}

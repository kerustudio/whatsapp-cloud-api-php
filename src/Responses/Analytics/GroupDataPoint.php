<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Analytics;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * One day of a group's messages from the business, their deliveries and reads by
 * participants, and the participants who joined or left.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/analytics#group-analytics
 */
final readonly class GroupDataPoint
{
    public function __construct(
        public ?string $groupId,
        public ?DateTimeImmutable $start,
        public ?DateTimeImmutable $end,
        public ?int $sent,
        public ?int $delivered,
        public ?int $read,
        public ?int $joined,
        public ?int $left,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'group_id'),
            Data::time($data, 'start'),
            Data::time($data, 'end'),
            Data::int($data, 'sent'),
            Data::int($data, 'delivered'),
            Data::int($data, 'read'),
            Data::int($data, 'joined'),
            Data::int($data, 'left'),
        );
    }
}

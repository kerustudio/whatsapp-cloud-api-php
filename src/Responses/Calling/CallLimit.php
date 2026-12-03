<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Calling;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * How often an action may be taken in a period, such as 1 permission request every `PT24H`.
 */
final readonly class CallLimit
{
    public function __construct(
        public ?string $period,
        public ?int $maxAllowed,
        public ?int $currentUsage,
        public ?DateTimeImmutable $resetsAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'time_period'),
            Data::int($data, 'max_allowed'),
            Data::int($data, 'current_usage'),
            Data::time($data, 'limit_expiration_time'),
        );
    }
}

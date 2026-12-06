<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A stretch of a day, from one 24-hour time such as `0830` to a later one.
 */
final readonly class OpeningHours
{
    private function __construct(
        public string $opens,
        public string $closes,
    ) {}

    public static function between(string $opens, string $closes): self
    {
        if (self::time($opens, 'opening time') >= self::time($closes, 'closing time')) {
            throw InvalidRequest::invalid('call hours', "must open before they close, not {$opens} to {$closes}");
        }

        return new self($opens, $closes);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data, string $opens, string $closes): ?self
    {
        $start = Data::string($data, $opens);
        $end = Data::string($data, $closes);

        return $start === null || $end === null ? null : new self($start, $end);
    }

    public function overlaps(self $other): bool
    {
        return $this->opens < $other->closes && $other->opens < $this->closes;
    }

    private static function time(string $time, string $field): string
    {
        if (preg_match('/^([01]\d|2[0-3])[0-5]\d$/', $time) !== 1) {
            throw InvalidRequest::invalid($field, "must be a 24-hour time such as 0830, not {$time}");
        }

        return $time;
    }
}

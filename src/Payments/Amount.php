<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A sum of money in minor units: ₹12.34 or R$12.34 is `Amount::of(1234)`. Both currencies
 * Meta supports use an offset of 100.
 */
final readonly class Amount
{
    public const OFFSET = 100;

    private function __construct(public int $value) {}

    public static function of(int $minorUnits): self
    {
        if ($minorUnits < 0) {
            throw InvalidMessage::invalid('amount', "[{$minorUnits}] is negative");
        }

        return new self($minorUnits);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * Reads Meta's `{value, offset}`, converting another offset to minor units.
     *
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $value = Data::int($data, 'value');
        $offset = Data::int($data, 'offset') ?? self::OFFSET;

        if ($value === null || $offset <= 0) {
            return null;
        }

        return new self(intdiv($value * self::OFFSET, $offset));
    }

    public function plus(self $other): self
    {
        return new self($this->value + $other->value);
    }

    public function minus(self $other): self
    {
        return self::of($this->value - $other->value);
    }

    public function times(int $quantity): self
    {
        return self::of($this->value * $quantity);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * @return array{value: int, offset: int}
     */
    public function toArray(): array
    {
        return ['value' => $this->value, 'offset' => self::OFFSET];
    }
}

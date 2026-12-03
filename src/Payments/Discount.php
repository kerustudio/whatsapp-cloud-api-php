<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * Money off an order. Name the program when the order is incentivised.
 */
final readonly class Discount
{
    public const MAX_TEXT_LENGTH = 60;

    public function __construct(
        public Amount $amount,
        public ?string $description = null,
        public ?string $programName = null,
    ) {
        if ($description !== null) {
            Assert::text($description, self::MAX_TEXT_LENGTH, 'discount description');
        }

        if ($programName !== null) {
            Assert::text($programName, self::MAX_TEXT_LENGTH, 'discount program name');
        }
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return array_filter([
            ...$this->amount->toArray(),
            'description' => $this->description,
            'discount_program_name' => $this->programName,
        ], static fn (int|string|null $value): bool => $value !== null);
    }
}

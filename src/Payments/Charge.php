<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Payments;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * Tax or shipping on an order, with an optional line of explanation.
 */
final readonly class Charge
{
    public const MAX_DESCRIPTION_LENGTH = 60;

    public function __construct(
        public Amount $amount,
        public ?string $description = null,
    ) {
        if ($description !== null) {
            Assert::text($description, self::MAX_DESCRIPTION_LENGTH, 'charge description');
        }
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [...$this->amount->toArray(), ...($this->description === null ? [] : ['description' => $this->description])];
    }
}

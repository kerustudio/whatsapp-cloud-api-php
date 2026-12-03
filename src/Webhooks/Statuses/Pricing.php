<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Statuses;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * How the message is billed. Meta adds categories and types over time, so they stay strings.
 */
final readonly class Pricing
{
    public function __construct(
        public bool $billable,
        public ?string $model,
        public ?string $type,
        public ?string $category,
        public ?string $subtype,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::bool($data, 'billable'),
            Data::string($data, 'pricing_model'),
            Data::string($data, 'type'),
            Data::string($data, 'category'),
            Data::string($data, 'subtype'),
        );
    }
}

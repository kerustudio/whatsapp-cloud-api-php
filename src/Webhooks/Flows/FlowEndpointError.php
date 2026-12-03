<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Flows;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * One kind of error behind an error rate alert, such as `INVALID_SCREEN_TRANSITION`.
 */
final readonly class FlowEndpointError
{
    public function __construct(
        public ?string $type,
        public ?float $rate,
        public ?int $count,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(Data::string($data, 'error_type'), Data::float($data, 'error_rate'), Data::int($data, 'error_count'));
    }
}

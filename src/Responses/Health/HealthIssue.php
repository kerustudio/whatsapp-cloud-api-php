<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Health;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Why an entity is blocked, and what Meta suggests doing about it.
 */
final readonly class HealthIssue
{
    public function __construct(
        public ?int $code,
        public ?string $description,
        public ?string $possibleSolution,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::int($data, 'error_code'),
            Data::string($data, 'error_description'),
            Data::string($data, 'possible_solution'),
        );
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Flows;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A problem Meta found in a Flow JSON, with where it is. Every one must be fixed before the
 * flow can be published.
 */
final readonly class FlowValidationError
{
    /**
     * @param  list<string>  $paths  the JSON paths the error points at
     */
    public function __construct(
        public ?string $error,
        public ?string $type,
        public ?string $message,
        public ?int $lineStart,
        public ?int $lineEnd,
        public ?int $columnStart,
        public ?int $columnEnd,
        public array $paths,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            Data::string($data, 'error'),
            Data::string($data, 'error_type'),
            Data::string($data, 'message'),
            Data::int($data, 'line_start'),
            Data::int($data, 'line_end'),
            Data::int($data, 'column_start'),
            Data::int($data, 'column_end'),
            array_values(array_filter(array_map(
                static fn (array $pointer): ?string => Data::string($pointer, 'path'),
                Data::objects($data, 'pointers'),
            ), is_string(...))),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<self>
     */
    public static function listFrom(array $data): array
    {
        return array_map(self::from(...), Data::objects($data, 'validation_errors'));
    }
}

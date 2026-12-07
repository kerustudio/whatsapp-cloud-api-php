<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Partners;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * A business portfolio, by its ID and name.
 */
final readonly class BusinessReference
{
    public function __construct(
        public string $id,
        public ?string $name = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'id');

        return $id === null ? null : new self($id, Data::string($data, 'name'));
    }
}

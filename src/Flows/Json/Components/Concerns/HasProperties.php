<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;

/**
 * Immutable storage for a component's Flow JSON properties. The class names its `TYPE`.
 *
 * @internal
 */
trait HasProperties
{
    /**
     * @param  array<string, mixed>  $properties
     */
    private function __construct(private readonly array $properties) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['type' => self::TYPE, ...Value::renderAll($this->properties)];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private function with(string $property, mixed $value): self
    {
        return new self([...$this->properties, $property => $value]);
    }

    private function without(string ...$properties): self
    {
        return new self(array_diff_key($this->properties, array_flip($properties)));
    }
}

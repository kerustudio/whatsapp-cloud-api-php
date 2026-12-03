<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;

/**
 * A component written as Flow JSON by hand, for those this builder doesn't model yet, such
 * as `NavigationList`, `ChipsSelector` or `CalendarPicker`.
 */
final readonly class RawComponent implements Component
{
    /**
     * @param  array<string, mixed>  $json
     */
    private function __construct(private array $json) {}

    /**
     * @param  array<string, mixed>  $json  the component, with its `type`
     */
    public static function of(array $json): self
    {
        if (! is_string($json['type'] ?? null) || $json['type'] === '') {
            throw InvalidRequest::invalid('component', 'needs a type');
        }

        return new self($json);
    }

    public function toArray(): array
    {
        return Value::renderAll($this->json);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;

/**
 * A template's components, checked as a whole: one body, at most one header, footer and
 * set of buttons, and one variable format throughout. Sent in Meta's order.
 *
 * @internal
 */
final readonly class ComponentSet
{
    private const ORDER = ['HEADER' => 0, 'BODY' => 1, 'FOOTER' => 2, 'BUTTONS' => 3];

    /**
     * @param  array<string, Component>  $components  by type
     */
    private function __construct(
        private array $components,
        public ?ParameterFormat $parameterFormat,
    ) {}

    /**
     * @param  list<Component>  $components
     */
    public static function of(array $components): self
    {
        $byType = [];
        $format = null;

        foreach ($components as $component) {
            if (isset($byType[$component->type()])) {
                throw InvalidRequest::invalid('template', 'can have only one '.strtolower($component->type()).' component');
            }

            $byType[$component->type()] = $component;
            $componentFormat = $component->parameterFormat();

            if ($componentFormat !== null && $format !== null && $componentFormat !== $format) {
                throw InvalidRequest::invalid('template', 'mixes named and positional variables across its components');
            }

            $format ??= $componentFormat;
        }

        if (! isset($byType['BODY'])) {
            throw InvalidRequest::invalid('template', 'needs a body');
        }

        uksort($byType, static fn (string $a, string $b): int => self::ORDER[$a] <=> self::ORDER[$b]);

        return new self($byType, $format);
    }

    public function isAuthentication(): bool
    {
        $body = $this->components['BODY'] ?? null;

        return $body instanceof Body && $body->isAuthentication;
    }

    public function hasOtpButton(): bool
    {
        $buttons = $this->components['BUTTONS'] ?? null;

        return $buttons instanceof Buttons && $buttons->hasOtp();
    }

    public function headerFormat(): ?string
    {
        $header = $this->components['HEADER'] ?? null;

        return $header instanceof Header ? $header->format : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function toArray(): array
    {
        return array_values(array_map(static fn (Component $component): array => $component->toArray(), $this->components));
    }
}

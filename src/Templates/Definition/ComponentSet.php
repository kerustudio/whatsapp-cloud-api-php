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
    private const ORDER = ['HEADER' => 0, 'BODY' => 1, 'FOOTER' => 2, 'BUTTONS' => 3, 'CAROUSEL' => 4, 'CALL_PERMISSION_REQUEST' => 5];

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

        self::assertInteractiveRules($byType);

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

    /**
     * Whether Meta requires the marketing category: multi-product and carousel templates.
     */
    public function isMarketingOnly(): bool
    {
        $buttons = $this->components['BUTTONS'] ?? null;

        return isset($this->components['CAROUSEL']) || ($buttons instanceof Buttons && $buttons->has('MPM'));
    }

    /**
     * Whether the template opens an order: order details and checkout templates.
     */
    public function opensOrder(): bool
    {
        $buttons = $this->components['BUTTONS'] ?? null;

        return $buttons instanceof Buttons && $buttons->has('ORDER_DETAILS');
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

    /**
     * Single-product templates pair a product header with a "View" button and keep their
     * body to 160 characters; multi-product templates need a text header; carousels sit
     * alone with the body; call permission requests take no other interactive component.
     *
     * @param  array<string, Component>  $components  by type
     */
    private static function assertInteractiveRules(array $components): void
    {
        $header = $components['HEADER'] ?? null;
        $body = $components['BODY'] ?? null;
        $buttons = $components['BUTTONS'] ?? null;
        $headerFormat = $header instanceof Header ? $header->format : null;
        $hasButton = static fn (string $type): bool => $buttons instanceof Buttons && $buttons->has($type);

        if (($headerFormat === 'PRODUCT') !== $hasButton('SPM')) {
            throw InvalidRequest::invalid('single-product template', 'pairs Header::product() with Button::singleProduct()');
        }

        if ($hasButton('SPM') && $body instanceof Body && $body->textLength() > Card::MAX_BODY_LENGTH) {
            throw InvalidRequest::tooLong('single-product template body text', Card::MAX_BODY_LENGTH);
        }

        if ($hasButton('MPM') && $headerFormat !== 'TEXT') {
            throw InvalidRequest::invalid('multi-product template', 'needs a text header');
        }

        if (isset($components['CAROUSEL']) && array_diff(array_keys($components), ['BODY', 'CAROUSEL']) !== []) {
            throw InvalidRequest::invalid('carousel template', 'has only a body and its cards');
        }

        if (isset($components['CALL_PERMISSION_REQUEST']) && ($buttons instanceof Buttons || isset($components['CAROUSEL']))) {
            throw InvalidRequest::invalid('call permission request', "can't be combined with buttons or a carousel");
        }
    }
}

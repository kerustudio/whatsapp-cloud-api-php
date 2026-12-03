<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition\Concerns;

use KeruStudio\WhatsAppCloudApi\Templates\Definition\Body;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Button;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Buttons;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\CallPermissionRequest;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Card;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Carousel;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Component;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\ComponentSet;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Footer;
use KeruStudio\WhatsAppCloudApi\Templates\Definition\Header;

/**
 * Immutable setters for a template's components.
 */
trait BuildsComponents
{
    /** @var array<string, Component> */
    private array $components = [];

    public function header(Header $header): static
    {
        return $this->withComponent($header);
    }

    public function body(Body $body): static
    {
        return $this->withComponent($body);
    }

    public function footer(Footer $footer): static
    {
        return $this->withComponent($footer);
    }

    public function buttons(Button ...$buttons): static
    {
        return $this->withComponent(Buttons::of(...$buttons));
    }

    public function carousel(Card ...$cards): static
    {
        return $this->withComponent(Carousel::of(...$cards));
    }

    /**
     * Asks the user's permission to call them, in a marketing or utility template.
     */
    public function callPermissionRequest(): static
    {
        return $this->withComponent(new CallPermissionRequest);
    }

    private function withComponent(Component $component): static
    {
        $copy = clone $this;
        $copy->components[$component->type()] = $component;

        return $copy;
    }

    private function componentSet(): ?ComponentSet
    {
        return $this->components === [] ? null : ComponentSet::of(array_values($this->components));
    }
}

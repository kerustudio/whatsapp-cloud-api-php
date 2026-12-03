<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;

/**
 * A part of a template definition: header, body, footer or buttons.
 */
interface Component
{
    /**
     * The component `type`: HEADER, BODY, FOOTER or BUTTONS.
     */
    public function type(): string;

    /**
     * The format of the component's variables, or null when it has none.
     */
    public function parameterFormat(): ?ParameterFormat;

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;

/**
 * Meta's `Switch`: shows the components of the case matching a value, such as
 * `Expression::form('delivery')`. Named so because `Switch` is a PHP keyword.
 */
final readonly class SwitchComponent implements Component
{
    use HasProperties;

    public const TYPE = 'Switch';

    /**
     * @param  array<string, list<Component>>  $cases  each value and the components it shows
     */
    public static function make(Expression $value, array $cases): self
    {
        if ($cases === []) {
            throw InvalidRequest::empty('Switch cases');
        }

        return new self(['value' => $value, 'cases' => $cases]);
    }
}

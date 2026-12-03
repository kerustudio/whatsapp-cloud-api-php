<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeHidden;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;

/**
 * The top-level title of a screen, up to 80 characters.
 */
final readonly class TextHeading implements Component
{
    use CanBeHidden;
    use HasProperties;

    public const TYPE = 'TextHeading';

    public const MAX_LENGTH = 80;

    public static function make(string|Expression $text): self
    {
        return new self(['text' => Value::text($text, self::MAX_LENGTH, 'heading')]);
    }
}

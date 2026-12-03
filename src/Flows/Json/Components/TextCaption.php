<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeHidden;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\FormatsText;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;

/**
 * Small print, up to 409 characters as Meta documents it.
 */
final readonly class TextCaption implements Component
{
    use CanBeHidden;
    use FormatsText;
    use HasProperties;

    public const TYPE = 'TextCaption';

    public const MAX_LENGTH = 409;

    public static function make(string|Expression $text): self
    {
        return new self(['text' => Value::text($text, self::MAX_LENGTH, 'caption')]);
    }
}

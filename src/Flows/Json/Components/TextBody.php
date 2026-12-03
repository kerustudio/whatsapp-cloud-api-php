<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeHidden;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\FormatsText;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;

/**
 * Body text, up to 4096 characters.
 */
final readonly class TextBody implements Component
{
    use CanBeHidden;
    use FormatsText;
    use HasProperties;

    public const TYPE = 'TextBody';

    public const MAX_LENGTH = 4096;

    public static function make(string|Expression $text): self
    {
        return new self(['text' => Value::text($text, self::MAX_LENGTH, 'body text')]);
    }
}

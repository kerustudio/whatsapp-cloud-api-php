<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeHidden;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;

/**
 * Long markdown text, such as terms of service. It shares its screen with nothing but a
 * footer (Flow JSON 6.3 and later).
 */
final readonly class RichText implements Component
{
    use CanBeHidden;
    use HasProperties;

    public const TYPE = 'RichText';

    /**
     * @param  string|list<string>|Expression  $markdown  the text, or its lines
     */
    public static function make(string|array|Expression $markdown): self
    {
        if ($markdown === []) {
            throw InvalidRequest::empty('rich text');
        }

        return new self(['text' => is_array($markdown) ? $markdown : Value::filled($markdown, 'rich text')]);
    }
}

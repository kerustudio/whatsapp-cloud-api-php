<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Action;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeHidden;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;

/**
 * A text link. Up to 2 per screen.
 */
final readonly class EmbeddedLink implements Component
{
    use CanBeHidden;
    use HasProperties;

    public const TYPE = 'EmbeddedLink';

    public const MAX_TEXT = 25;

    /**
     * @param  Action  $onClick  navigate, data_exchange or open_url
     */
    public static function make(string|Expression $text, Action $onClick): self
    {
        return new self([
            'text' => Value::text($text, self::MAX_TEXT, 'link text'),
            'on-click-action' => $onClick->allowedOn(self::TYPE, Action::NAVIGATE, Action::DATA_EXCHANGE, Action::OPEN_URL),
        ]);
    }
}

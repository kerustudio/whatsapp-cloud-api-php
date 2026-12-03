<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Action;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeHidden;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeRequired;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * A checkbox to agree to something. Up to 5 per screen.
 */
final readonly class OptIn implements Component
{
    use CanBeHidden;
    use CanBeRequired;
    use HasProperties;

    public const TYPE = 'OptIn';

    public const MAX_LABEL = 120;

    public static function make(string $name, string|Expression $label): self
    {
        return new self(['name' => Guard::filled($name, 'input name'), 'label' => Value::text($label, self::MAX_LABEL, 'opt-in label')]);
    }

    /**
     * Adds a "Read more" link that runs the action: navigate, data_exchange or open_url.
     */
    public function readMore(Action $action): self
    {
        return $this->with('on-click-action', $action->allowedOn(self::TYPE, Action::NAVIGATE, Action::DATA_EXCHANGE, Action::OPEN_URL));
    }

    public function initValue(bool|Expression $checked): self
    {
        return $this->with('init-value', $checked);
    }
}

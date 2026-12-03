<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Action;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeDisabled;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;

/**
 * The screen's main button. A screen has at most one, and a terminal screen needs one.
 */
final readonly class Footer implements Component
{
    use CanBeDisabled;
    use HasProperties;

    public const TYPE = 'Footer';

    public const MAX_LABEL = 35;

    public const MAX_CAPTION = 15;

    /**
     * @param  Action  $onClick  navigate, complete or data_exchange
     */
    public static function make(string|Expression $label, Action $onClick): self
    {
        return new self([
            'label' => Value::text($label, self::MAX_LABEL, 'footer label'),
            'on-click-action' => $onClick->allowedOn(self::TYPE, Action::NAVIGATE, Action::COMPLETE, Action::DATA_EXCHANGE),
        ]);
    }

    /**
     * Captions beside the button, replacing a center caption.
     */
    public function captions(string|Expression $left, string|Expression $right): self
    {
        return $this->without('center-caption')
            ->with('left-caption', Value::text($left, self::MAX_CAPTION, 'left caption'))
            ->with('right-caption', Value::text($right, self::MAX_CAPTION, 'right caption'));
    }

    /**
     * A caption above the button, replacing side captions.
     */
    public function centerCaption(string|Expression $caption): self
    {
        return $this->without('left-caption', 'right-caption')
            ->with('center-caption', Value::text($caption, self::MAX_CAPTION, 'center caption'));
    }
}

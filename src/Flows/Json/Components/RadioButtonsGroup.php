<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeDisabled;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeHidden;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeRequired;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasErrorMessage;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasOptions;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\ReactsToSelection;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Option;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * Options the user picks one of.
 */
final readonly class RadioButtonsGroup implements Component
{
    use CanBeDisabled;
    use CanBeHidden;
    use CanBeRequired;
    use HasErrorMessage;
    use HasOptions;
    use HasProperties;
    use ReactsToSelection;

    public const TYPE = 'RadioButtonsGroup';

    public const MAX_LABEL = 30;

    public const MAX_OPTIONS = 20;

    /**
     * @param  list<Option>|Expression  $options
     */
    public static function make(string $name, string|Expression $label, array|Expression $options): self
    {
        return new self([
            'name' => Guard::filled($name, 'input name'),
            'label' => Value::text($label, self::MAX_LABEL, 'RadioButtonsGroup label'),
            'data-source' => self::options($options, self::MAX_OPTIONS),
        ]);
    }

    /**
     * The ID of the option picked at first.
     */
    public function initValue(string|Expression $value): self
    {
        return $this->with('init-value', $value);
    }

    public function description(string|Expression $description): self
    {
        return $this->with('description', Value::filled($description, 'description'));
    }

    public function mediaSize(MediaSize $size): self
    {
        return $this->with('media-size', $size->value);
    }
}

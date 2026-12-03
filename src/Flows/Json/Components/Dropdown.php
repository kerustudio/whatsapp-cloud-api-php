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
 * A list the user picks one option from.
 */
final readonly class Dropdown implements Component
{
    use CanBeDisabled;
    use CanBeHidden;
    use CanBeRequired;
    use HasErrorMessage;
    use HasOptions;
    use HasProperties;
    use ReactsToSelection;

    public const TYPE = 'Dropdown';

    public const MAX_LABEL = 20;

    public const MAX_OPTIONS = 200;

    public const MAX_OPTIONS_WITH_IMAGES = 100;

    /**
     * @param  list<Option>|Expression  $options
     */
    public static function make(string $name, string|Expression $label, array|Expression $options): self
    {
        return new self([
            'name' => Guard::filled($name, 'input name'),
            'label' => Value::text($label, self::MAX_LABEL, 'Dropdown label'),
            'data-source' => self::options($options, self::maxOptions($options)),
        ]);
    }

    /**
     * The ID of the option picked at first.
     */
    public function initValue(string|Expression $value): self
    {
        return $this->with('init-value', $value);
    }

    /**
     * @param  list<Option>|Expression  $options
     */
    private static function maxOptions(array|Expression $options): int
    {
        if ($options instanceof Expression) {
            return self::MAX_OPTIONS;
        }

        foreach ($options as $option) {
            if ($option->hasImage()) {
                return self::MAX_OPTIONS_WITH_IMAGES;
            }
        }

        return self::MAX_OPTIONS;
    }
}

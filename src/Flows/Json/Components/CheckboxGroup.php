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
 * Options the user can tick several of.
 */
final readonly class CheckboxGroup implements Component
{
    use CanBeDisabled;
    use CanBeHidden;
    use CanBeRequired;
    use HasErrorMessage;
    use HasOptions;
    use HasProperties;
    use ReactsToSelection;

    public const TYPE = 'CheckboxGroup';

    public const MAX_LABEL = 30;

    public const MAX_OPTIONS = 20;

    /**
     * @param  list<Option>|Expression  $options
     */
    public static function make(string $name, string|Expression $label, array|Expression $options): self
    {
        return new self([
            'name' => Guard::filled($name, 'input name'),
            'label' => Value::text($label, self::MAX_LABEL, 'CheckboxGroup label'),
            'data-source' => self::options($options, self::MAX_OPTIONS),
        ]);
    }

    /**
     * The IDs of the options ticked at first.
     *
     * @param  list<string>|Expression  $value
     */
    public function initValue(array|Expression $value): self
    {
        return $this->with('init-value', $value);
    }

    public function minSelected(int|Expression $count): self
    {
        return $this->with('min-selected-items', $count instanceof Expression ? $count : Guard::positive($count, 'min selected items'));
    }

    public function maxSelected(int|Expression $count): self
    {
        return $this->with('max-selected-items', $count instanceof Expression ? $count : Guard::positive($count, 'max selected items'));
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

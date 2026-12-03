<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeDisabled;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeHidden;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeRequired;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasErrorMessage;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasHelperText;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * A multi-line input.
 */
final readonly class TextArea implements Component
{
    use CanBeDisabled;
    use CanBeHidden;
    use CanBeRequired;
    use HasErrorMessage;
    use HasHelperText;
    use HasProperties;

    public const TYPE = 'TextArea';

    public const MAX_LABEL = 20;

    public static function make(string $name, string|Expression $label): self
    {
        return new self(['name' => Guard::filled($name, 'input name'), 'label' => Value::text($label, self::MAX_LABEL, 'input label')]);
    }

    /**
     * Meta's default is 600.
     */
    public function maxLength(int|Expression $length): self
    {
        return $this->with('max-length', $length instanceof Expression ? $length : Guard::positive($length, 'max length'));
    }

    public function initValue(string|Expression $value): self
    {
        return $this->with('init-value', $value);
    }
}

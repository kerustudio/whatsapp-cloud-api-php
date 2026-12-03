<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeHidden;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeRequired;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasHelperText;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * A one-line input.
 */
final readonly class TextInput implements Component
{
    use CanBeHidden;
    use CanBeRequired;
    use HasHelperText;
    use HasProperties;

    public const TYPE = 'TextInput';

    public const MAX_LABEL = 20;

    public const MAX_ERROR_MESSAGE = 30;

    private const PATTERN_INPUT_TYPES = [InputType::Text, InputType::Number, InputType::Password, InputType::Passcode];

    public static function make(string $name, string|Expression $label): self
    {
        return new self(['name' => Guard::filled($name, 'input name'), 'label' => Value::text($label, self::MAX_LABEL, 'input label')]);
    }

    public function inputType(InputType $type): self
    {
        if (isset($this->properties['pattern']) && ! in_array($type, self::PATTERN_INPUT_TYPES, true)) {
            throw InvalidRequest::invalid("input type [{$type->value}]", "can't have a pattern");
        }

        return $this->with('input-type', $type);
    }

    /**
     * A regular expression the whole value must match, written without delimiters (`[A-Z]\d{3}`),
     * with the helper text Meta requires to explain it. Flow JSON 6.2 and later.
     */
    public function pattern(string $regex, string|Expression $helperText): self
    {
        $type = $this->properties['input-type'] ?? InputType::Text;

        if (! in_array($type, self::PATTERN_INPUT_TYPES, true)) {
            throw InvalidRequest::invalid('pattern', 'only fits text, number, password and passcode inputs');
        }

        return $this->with('pattern', Guard::filled($regex, 'pattern'))->helperText($helperText);
    }

    public function minChars(int|Expression $chars): self
    {
        return $this->with('min-chars', $chars instanceof Expression ? $chars : Guard::positive($chars, 'min chars'));
    }

    /**
     * Meta's default is 80.
     */
    public function maxChars(int|Expression $chars): self
    {
        return $this->with('max-chars', $chars instanceof Expression ? $chars : Guard::positive($chars, 'max chars'));
    }

    public function initValue(string|Expression $value): self
    {
        return $this->with('init-value', $value);
    }

    public function errorMessage(string|Expression $message): self
    {
        return $this->with('error-message', Value::text($message, self::MAX_ERROR_MESSAGE, 'error message'));
    }
}

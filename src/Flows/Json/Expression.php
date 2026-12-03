<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json;

use JsonSerializable;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use Stringable;

/**
 * A dynamic value in Flow JSON: a reference to screen data or form input, or a nested
 * expression joining them with text.
 *
 *     Expression::form('first_name')                        // ${form.first_name}
 *     Expression::concat('Hello ', Expression::form('name')) // `'Hello ' ${form.name}`
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/flows/guides/flowjson#dynamic-properties
 */
final readonly class Expression implements JsonSerializable, Stringable
{
    private function __construct(private string $value) {}

    /**
     * Data given to the screen by the previous screen or the endpoint: `${data.name}`.
     */
    public static function data(string $field): self
    {
        return new self('${data.'.self::field($field).'}');
    }

    /**
     * What the user entered in an input on this screen: `${form.name}`.
     */
    public static function form(string $field): self
    {
        return new self('${form.'.self::field($field).'}');
    }

    /**
     * Data of another screen: `${screen.SCREEN.data.name}`.
     */
    public static function screenData(string $screen, string $field): self
    {
        return new self('${screen.'.self::field($screen).'.data.'.self::field($field).'}');
    }

    /**
     * What the user entered on another screen: `${screen.SCREEN.form.name}`.
     */
    public static function screenForm(string $screen, string $field): self
    {
        return new self('${screen.'.self::field($screen).'.form.'.self::field($field).'}');
    }

    /**
     * Text joined with dynamic values, as a nested expression. Writing
     * "Hello ${form.name}" instead shows the reference literally.
     */
    public static function concat(string|self ...$parts): self
    {
        if ($parts === []) {
            throw InvalidRequest::invalid('expression', 'needs at least one part');
        }

        return new self('`'.implode(' ', array_map(self::part(...), $parts)).'`');
    }

    /**
     * An expression written by hand, such as an `If` condition:
     * `Expression::raw("\${form.age} >= 18 && \${form.opt_in}")`.
     */
    public static function raw(string $expression): self
    {
        if (trim($expression) === '') {
            throw InvalidRequest::empty('expression');
        }

        return new self($expression);
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }

    private static function field(string $name): string
    {
        if (preg_match('/^[^\s.{}$`\'"]+$/', $name) !== 1) {
            throw InvalidRequest::invalid("field name [{$name}]", "can't be empty or hold spaces, dots, braces, dollar signs or quotes");
        }

        return $name;
    }

    private static function part(string|self $part): string
    {
        if ($part instanceof self) {
            return $part->value;
        }

        if (str_contains($part, "'")) {
            throw InvalidRequest::invalid("expression text [{$part}]", "can't hold a straight quote ('), which Meta documents no escape for; use ’ instead");
        }

        return "'".str_replace('`', '\\`', $part)."'";
    }
}

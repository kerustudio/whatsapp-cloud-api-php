<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;

/**
 * The variables in a template text and their example values, checked against Meta's rules:
 * named variables are unique lowercase words with underscores, positional ones run from
 * {{1}} in order, and every variable needs an example.
 *
 * @internal
 */
final readonly class Placeholders
{
    /**
     * @param  list<string>  $names  the variables in order of appearance
     * @param  list<string>  $examples  their example values, in the same order
     */
    private function __construct(
        public ?ParameterFormat $format,
        public array $names,
        public array $examples,
    ) {}

    /**
     * @param  array<array-key, string>  $examples  a list for {{1}}, {{2}}…, or values by name
     */
    public static function in(string $text, array $examples, string $field, ?int $max = null): self
    {
        preg_match_all('/\{\{(.*?)\}\}/', $text, $matches);
        $names = $matches[1];

        if ($names === []) {
            if ($examples !== []) {
                throw InvalidRequest::invalid($field, 'has examples but no variables');
            }

            return new self(null, [], []);
        }

        if ($max !== null && count($names) > $max) {
            throw InvalidRequest::invalid($field, "can have at most {$max} variable".($max === 1 ? '' : 's'));
        }

        $format = self::format($names, $field);

        if (count(array_unique($names)) !== count($names)) {
            throw InvalidRequest::invalid($field, 'uses a variable more than once');
        }

        return $format === ParameterFormat::Positional
            ? self::positional($names, $examples, $field)
            : self::named($names, $examples, $field);
    }

    /**
     * @param  list<string>  $names
     */
    private static function format(array $names, string $field): ParameterFormat
    {
        $positional = 0;

        foreach ($names as $name) {
            if (preg_match('/^[1-9]\d*$/', $name) === 1) {
                $positional++;
            } elseif (preg_match('/^[a-z_]+$/', $name) !== 1) {
                throw InvalidRequest::invalid($field, "has the variable {{{$name}}}, but variables are {{1}}, {{2}}… or lowercase words with underscores such as {{first_name}}");
            }
        }

        if ($positional !== 0 && $positional !== count($names)) {
            throw InvalidRequest::invalid($field, 'mixes named and positional variables');
        }

        return $positional === 0 ? ParameterFormat::Named : ParameterFormat::Positional;
    }

    /**
     * @param  list<string>  $names
     * @param  array<array-key, string>  $examples
     */
    private static function positional(array $names, array $examples, string $field): self
    {
        $expected = array_map(strval(...), range(1, count($names)));

        if ($names !== $expected) {
            throw InvalidRequest::invalid($field, 'must number its variables {{1}}, {{2}}… in order');
        }

        if (! array_is_list($examples) || count($examples) !== count($names)) {
            throw InvalidRequest::invalid($field, 'needs a list of '.count($names).' example value'.(count($names) === 1 ? '' : 's').', one per variable in order');
        }

        return new self(ParameterFormat::Positional, $names, self::filled($examples, $field));
    }

    /**
     * @param  list<string>  $names
     * @param  array<array-key, string>  $examples
     */
    private static function named(array $names, array $examples, string $field): self
    {
        $missing = array_diff($names, array_map(strval(...), array_keys($examples)));
        $extra = array_diff(array_map(strval(...), array_keys($examples)), $names);

        if ($missing !== [] || $extra !== []) {
            throw InvalidRequest::invalid($field, 'needs one example per variable, keyed by name: missing ['.implode(', ', $missing).'], unknown ['.implode(', ', $extra).']');
        }

        return new self(ParameterFormat::Named, $names, self::filled(array_map(static fn (string $name): string => $examples[$name], $names), $field));
    }

    /**
     * @param  array<array-key, string>  $examples
     * @return list<string>
     */
    private static function filled(array $examples, string $field): array
    {
        foreach ($examples as $example) {
            if (trim($example) === '') {
                throw InvalidRequest::empty("{$field} example");
            }
        }

        return array_values($examples);
    }

    /**
     * Examples in the shape Meta asks for: `{prefix}` with the values for positional
     * variables, `{prefix}_named_params` with name and value pairs for named ones.
     *
     * @return array<string, mixed>
     */
    public function example(string $prefix, bool $nested = false): array
    {
        if (! $this->format instanceof ParameterFormat) {
            return [];
        }

        if ($this->format === ParameterFormat::Positional) {
            return [$prefix => $nested ? [$this->examples] : $this->examples];
        }

        return [$prefix.'_named_params' => array_map(
            fn (string $name, string $example): array => ['param_name' => $name, 'example' => $example],
            $this->names,
            $this->examples,
        )];
    }
}

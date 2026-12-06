<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;

/**
 * The template's text, the one component every template has.
 */
final readonly class Body implements Component
{
    public const MAX_TEXT_LENGTH = 1024;

    /**
     * @param  array<string, mixed>  $fields
     */
    private function __construct(
        private array $fields,
        private ?ParameterFormat $parameterFormat,
        public bool $isAuthentication,
    ) {}

    /**
     * Text of up to 1024 characters, with an example for each variable: a list for `{{1}}`,
     * `{{2}}`…, or values keyed by name for `{{first_name}}`.
     *
     * @param  array<array-key, string>  $examples
     */
    public static function text(string $text, array $examples = []): self
    {
        Guard::text($text, self::MAX_TEXT_LENGTH, 'body text');
        $placeholders = Placeholders::in($text, $examples, 'body text');

        $fields = ['text' => $text];

        if ($placeholders->format instanceof ParameterFormat) {
            $fields['example'] = $placeholders->example('body_text', nested: true);
        }

        return new self($fields, $placeholders->format, false);
    }

    /**
     * The fixed body of an authentication template: "<code> is your verification code.",
     * optionally followed by "For your security, do not share this code."
     */
    public static function authentication(bool $securityRecommendation = true): self
    {
        return new self(['add_security_recommendation' => $securityRecommendation], null, true);
    }

    public function textLength(): int
    {
        return is_string($this->fields['text'] ?? null) ? mb_strlen($this->fields['text']) : 0;
    }

    public function type(): string
    {
        return 'BODY';
    }

    public function parameterFormat(): ?ParameterFormat
    {
        return $this->parameterFormat;
    }

    public function toArray(): array
    {
        return ['type' => 'BODY', ...$this->fields];
    }
}

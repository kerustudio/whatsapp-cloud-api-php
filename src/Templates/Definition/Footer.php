<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;

final readonly class Footer implements Component
{
    public const MAX_TEXT_LENGTH = 60;

    public const MAX_CODE_EXPIRATION_MINUTES = 90;

    /**
     * @param  array<string, mixed>  $fields
     */
    private function __construct(private array $fields) {}

    public static function text(string $text): self
    {
        return new self(['text' => Guard::text($text, self::MAX_TEXT_LENGTH, 'footer text')]);
    }

    /**
     * The footer of an authentication template: "This code expires in <minutes> minutes."
     */
    public static function codeExpiration(int $minutes): self
    {
        if ($minutes < 1 || $minutes > self::MAX_CODE_EXPIRATION_MINUTES) {
            throw InvalidRequest::outOfRange('code expiration in minutes', $minutes, 1, self::MAX_CODE_EXPIRATION_MINUTES);
        }

        return new self(['code_expiration_minutes' => $minutes]);
    }

    public function type(): string
    {
        return 'FOOTER';
    }

    public function parameterFormat(): ?ParameterFormat
    {
        return null;
    }

    public function toArray(): array
    {
        return ['type' => 'FOOTER', ...$this->fields];
    }
}

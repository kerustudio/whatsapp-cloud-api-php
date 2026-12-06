<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Templates\Definition;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Templates\ParameterFormat;

/**
 * A template header: text with at most one variable, media, or a location set at send time.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/components
 */
final readonly class Header implements Component
{
    public const MAX_TEXT_LENGTH = 60;

    /**
     * @param  array<string, mixed>  $fields
     */
    private function __construct(
        public string $format,
        private array $fields,
        private ?ParameterFormat $parameterFormat = null,
    ) {}

    /**
     * Text of up to 60 characters, with at most one variable and its example:
     * `Header::text('Our {{1}} is on!', ['Spring Sale'])` or
     * `Header::text('Hi {{name}}', ['name' => 'Pablo'])`.
     *
     * @param  array<array-key, string>  $example
     */
    public static function text(string $text, array $example = []): self
    {
        Guard::text($text, self::MAX_TEXT_LENGTH, 'header text');
        $placeholders = Placeholders::in($text, $example, 'header text', max: 1);

        $fields = ['text' => $text];

        if ($placeholders->format instanceof ParameterFormat) {
            $fields['example'] = $placeholders->example('header_text');
        }

        return new self('TEXT', $fields, $placeholders->format);
    }

    /**
     * An image header. The handle is a sample uploaded with the Resumable Upload API. The
     * image itself is chosen when sending.
     */
    public static function image(string $handle): self
    {
        return self::media('IMAGE', $handle);
    }

    public static function video(string $handle): self
    {
        return self::media('VIDEO', $handle);
    }

    public static function document(string $handle): self
    {
        return self::media('DOCUMENT', $handle);
    }

    /**
     * A GIF header: an MP4 of at most 3.5 MB, for the Marketing Messages API only.
     */
    public static function gif(string $handle): self
    {
        return self::media('GIF', $handle);
    }

    /**
     * A map whose location is given at send time, for utility and marketing templates.
     */
    public static function location(): self
    {
        return new self('LOCATION', []);
    }

    /**
     * The product chosen at send time, for single-product templates and product cards.
     */
    public static function product(): self
    {
        return new self('PRODUCT', []);
    }

    public function type(): string
    {
        return 'HEADER';
    }

    public function parameterFormat(): ?ParameterFormat
    {
        return $this->parameterFormat;
    }

    public function toArray(): array
    {
        return ['type' => 'HEADER', 'format' => $this->format, ...$this->fields];
    }

    private static function media(string $format, string $handle): self
    {
        if (trim($handle) === '') {
            throw InvalidRequest::empty(strtolower($format).' header handle');
        }

        return new self($format, ['example' => ['header_handle' => [$handle]]]);
    }
}

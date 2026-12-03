<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json;

use JsonSerializable;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * One choice in a checkbox group, radio buttons group or dropdown.
 */
final readonly class Option implements JsonSerializable
{
    public const MAX_TITLE = 30;

    public const MAX_DESCRIPTION = 300;

    public const MAX_METADATA = 20;

    /**
     * @param  array<string, mixed>  $fields
     */
    private function __construct(private array $fields) {}

    public static function make(string $id, string $title): self
    {
        return new self(['id' => Guard::filled($id, 'option ID'), 'title' => Guard::text($title, self::MAX_TITLE, 'option title')]);
    }

    public function description(string $description): self
    {
        return $this->with('description', Guard::text($description, self::MAX_DESCRIPTION, 'option description'));
    }

    public function metadata(string $metadata): self
    {
        return $this->with('metadata', Guard::text($metadata, self::MAX_METADATA, 'option metadata'));
    }

    public function enabled(bool $enabled = true): self
    {
        return $this->with('enabled', $enabled);
    }

    /**
     * A JPEG or PNG image, base64-encoded, with text for screen readers.
     */
    public function image(string $base64, ?string $altText = null): self
    {
        if (base64_decode($base64, true) === false) {
            throw InvalidRequest::invalid('option image', 'must be base64-encoded');
        }

        $option = $this->with('image', $base64);

        return $altText === null ? $option : $option->with('alt-text', Guard::filled($altText, 'option alt text'));
    }

    public function hasImage(): bool
    {
        return isset($this->fields['image']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->fields;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->fields;
    }

    private function with(string $field, mixed $value): self
    {
        return new self([...$this->fields, $field => $value]);
    }
}

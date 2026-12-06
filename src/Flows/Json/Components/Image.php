<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Flows\Json\Components;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidRequest;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\CanBeHidden;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Components\Concerns\HasProperties;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Expression;
use KeruStudio\WhatsAppCloudApi\Flows\Json\Value;
use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * A JPEG or PNG image, base64-encoded, up to 3 per screen. Meta recommends 300 KB at most.
 */
final readonly class Image implements Component
{
    use CanBeHidden;
    use HasProperties;

    public const TYPE = 'Image';

    public static function make(string|Expression $base64): self
    {
        if (is_string($base64) && base64_decode($base64, true) === false) {
            throw InvalidRequest::invalid('image', 'must be base64-encoded');
        }

        return new self(['src' => $base64]);
    }

    public function width(int|Expression $pixels): self
    {
        return $this->with('width', $pixels instanceof Expression ? $pixels : Guard::positive($pixels, 'image width'));
    }

    public function height(int|Expression $pixels): self
    {
        return $this->with('height', $pixels instanceof Expression ? $pixels : Guard::positive($pixels, 'image height'));
    }

    public function scaleType(ScaleType $type): self
    {
        return $this->with('scale-type', $type->value);
    }

    /**
     * Width over height. Meta's default is 1.
     */
    public function aspectRatio(float|Expression $ratio): self
    {
        if (is_float($ratio) && $ratio <= 0) {
            throw InvalidRequest::invalid('aspect ratio', 'must be above zero');
        }

        return $this->with('aspect-ratio', $ratio);
    }

    /**
     * Text for screen readers.
     */
    public function altText(string|Expression $text): self
    {
        return $this->with('alt-text', Value::filled($text, 'alt text'));
    }
}

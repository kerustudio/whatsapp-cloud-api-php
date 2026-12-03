<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Media\Media;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * The header of an interactive message: text, or an image, video or document.
 */
final readonly class Header
{
    public const MAX_TEXT_LENGTH = 60;

    private function __construct(
        public string $type,
        public ?string $text = null,
        public ?Media $media = null,
    ) {}

    public static function text(string $text): self
    {
        return new self('text', Assert::text($text, self::MAX_TEXT_LENGTH, 'header text'));
    }

    public static function image(Media|string $image): self
    {
        return new self('image', media: Media::from($image));
    }

    public static function video(Media|string $video): self
    {
        return new self('video', media: Media::from($video));
    }

    public static function document(Media|string $document): self
    {
        return new self('document', media: Media::from($document));
    }

    public function isText(): bool
    {
        return ! $this->media instanceof Media;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->media instanceof Media
            ? ['type' => $this->type, $this->type => $this->media->toArray()]
            : ['type' => 'text', 'text' => $this->text];
    }
}

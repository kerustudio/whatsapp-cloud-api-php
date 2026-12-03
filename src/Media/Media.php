<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Media;

use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * Media for a message: an uploaded asset's ID, which Meta recommends, or a public URL.
 */
final readonly class Media
{
    private function __construct(
        public ?string $id,
        public ?string $url,
    ) {}

    /**
     * Wraps an uploaded media ID or a URL: strings starting with http:// or https:// are URLs.
     */
    public static function from(self|string $media): self
    {
        return match (true) {
            $media instanceof self => $media,
            str_starts_with($media, 'http://'), str_starts_with($media, 'https://') => self::url($media),
            default => self::id($media),
        };
    }

    public static function id(string $id): self
    {
        return new self(Assert::filled($id, 'media ID'), null);
    }

    public static function url(string $url): self
    {
        return new self(null, Assert::url($url, 'media URL'));
    }

    public function isUrl(): bool
    {
        return $this->url !== null;
    }

    /**
     * @return array{id: string}|array{link: string}
     */
    public function toArray(): array
    {
        return $this->id !== null ? ['id' => $this->id] : ['link' => (string) $this->url];
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Media;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;

/**
 * Media for a message: an uploaded asset's ID, which Meta recommends, or a public URL.
 */
final readonly class Media
{
    private function __construct(
        public ?string $id,
        public ?string $url,
    ) {}

    public static function id(string $id): self
    {
        if (trim($id) === '') {
            throw InvalidMessage::invalid('media ID', 'is empty');
        }

        return new self($id, null);
    }

    public static function url(string $url): self
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);

        if (filter_var($url, FILTER_VALIDATE_URL) === false || ! in_array($scheme, ['http', 'https'], true)) {
            throw InvalidMessage::invalid('media URL', "[{$url}] is not an http or https URL");
        }

        return new self(null, $url);
    }

    /**
     * @return array{id: string}|array{link: string}
     */
    public function toArray(): array
    {
        return $this->id !== null ? ['id' => $this->id] : ['link' => (string) $this->url];
    }
}

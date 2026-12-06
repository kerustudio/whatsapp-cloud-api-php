<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Analytics;

use KeruStudio\WhatsAppCloudApi\Support\Data;

/**
 * Clicks on one template button: `url_button` and `quick_reply_button` count every click,
 * and `unique_url_button` counts each WhatsApp account once.
 */
final readonly class ButtonClicks
{
    public const UNIQUE_URL_BUTTON = 'unique_url_button';

    public function __construct(
        public ?string $type,
        public ?string $buttonContent,
        public int $count,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(Data::string($data, 'type'), Data::string($data, 'button_content'), Data::int($data, 'count') ?? 0);
    }

    public function isUnique(): bool
    {
        return $this->type === self::UNIQUE_URL_BUTTON;
    }
}

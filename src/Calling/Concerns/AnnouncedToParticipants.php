<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Calling\Concerns;

use KeruStudio\WhatsAppCloudApi\Support\Guard;

/**
 * A call feature WhatsApp announces in the chosen language, followed by the purpose.
 */
trait AnnouncedToParticipants
{
    public const MAX_PURPOSE_LENGTH = 250;

    private function __construct(
        public readonly bool $enabled,
        public readonly ?string $purpose,
        public readonly ?string $language,
    ) {}

    /**
     * @param  string  $purpose  Spoken after WhatsApp's phrase, in the announcement language. Up to 250 characters.
     * @param  string  $language  Such as `en_US`. Calling's guides list the languages with a spoken phrase.
     */
    public static function enabled(string $purpose, string $language): self
    {
        return new self(true, Guard::text($purpose, self::MAX_PURPOSE_LENGTH, self::FEATURE.' purpose'), Guard::filled($language, self::FEATURE.' announcement language'));
    }

    /**
     * Turned off for the call, as when it is left out.
     */
    public static function disabled(): self
    {
        return new self(false, null, null);
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        if (! $this->enabled) {
            return ['status' => 'DISABLED'];
        }

        return ['status' => 'ENABLED', 'purpose' => (string) $this->purpose, 'announcement_language' => (string) $this->language];
    }
}

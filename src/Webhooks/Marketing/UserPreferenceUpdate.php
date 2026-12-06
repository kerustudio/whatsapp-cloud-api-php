<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Marketing;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Support\Fingerprint;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * A user stopped or resumed marketing messages from the business. Feedback from the "Offers
 * and announcements" setting doesn't trigger it.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/user_preferences
 */
final readonly class UserPreferenceUpdate implements Update
{
    public const MARKETING = 'marketing_messages';

    public const STOP = 'stop';

    public const RESUME = 'resume';

    public function __construct(
        public ?User $user,
        public ?string $category,
        public ?string $value,
        public ?string $detail,
        public ?DateTimeImmutable $at,
    ) {}

    public function stoppedMarketing(): bool
    {
        return $this->category === self::MARKETING && $this->value === self::STOP;
    }

    public function resumedMarketing(): bool
    {
        return $this->category === self::MARKETING && $this->value === self::RESUME;
    }

    public function dedupeKey(): string
    {
        return 'user_preference:'.Fingerprint::of($this);
    }
}

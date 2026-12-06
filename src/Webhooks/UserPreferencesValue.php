<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Identities;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\BelongsToPhoneNumber;
use KeruStudio\WhatsAppCloudApi\Webhooks\Marketing\UserPreferenceUpdate;

/**
 * A change in the `user_preferences` field: users' marketing message preferences, with their
 * names from `contacts`.
 */
final readonly class UserPreferencesValue implements PhoneNumberChange
{
    use BelongsToPhoneNumber;

    public const FIELD = 'user_preferences';

    /**
     * @param  list<UserPreferenceUpdate>  $preferences
     */
    public function __construct(
        public Metadata $metadata,
        public array $preferences,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        $contacts = array_map(ContactProfile::from(...), Data::objects($value, 'contacts'));

        return new self(
            Metadata::from(Data::object($value, 'metadata')),
            array_map(static function (array $preference) use ($contacts): UserPreferenceUpdate {
                $user = Identities::fromObject($preference);

                return new UserPreferenceUpdate(
                    ContactProfile::find($contacts, $user?->phone, $user?->userId)->user ?? $user,
                    Data::string($preference, 'category'),
                    Data::string($preference, 'value'),
                    Data::string($preference, 'detail'),
                    Data::time($preference, 'timestamp'),
                );
            }, Data::objects($value, 'user_preferences')),
        );
    }

    public function updates(): array
    {
        return $this->preferences;
    }
}

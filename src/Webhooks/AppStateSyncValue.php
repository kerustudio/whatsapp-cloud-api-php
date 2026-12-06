<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Identities;
use KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp\ContactSync;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\BelongsToPhoneNumber;

/**
 * A change in the `smb_app_state_sync` field: contacts synchronized from the WhatsApp Business
 * app. Other kinds of state are left out until Meta documents them.
 */
final readonly class AppStateSyncValue implements PhoneNumberChange
{
    use BelongsToPhoneNumber;

    public const FIELD = 'smb_app_state_sync';

    private const CONTACT = 'contact';

    /**
     * @param  list<ContactSync>  $contacts
     */
    public function __construct(
        public Metadata $metadata,
        public array $contacts,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        $contacts = array_filter(Data::objects($value, 'state_sync'), static fn (array $state): bool => Data::string($state, 'type') === self::CONTACT);

        return new self(Metadata::from(Data::object($value, 'metadata')), array_values(array_map(self::contact(...), $contacts)));
    }

    public function updates(): array
    {
        return $this->contacts;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private static function contact(array $state): ContactSync
    {
        $contact = Data::object($state, 'contact');

        return new ContactSync(
            Identities::user(
                Data::string($contact, 'phone_number'),
                Data::string($contact, 'user_id'),
                Data::string($contact, 'parent_user_id'),
                Data::string($contact, 'username'),
                Data::string($contact, 'full_name'),
            ),
            Data::string($contact, 'first_name'),
            Data::string($state, 'action'),
            Data::time(Data::object($state, 'metadata'), 'timestamp'),
        );
    }
}

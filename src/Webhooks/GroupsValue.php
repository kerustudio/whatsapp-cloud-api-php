<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\BelongsToPhoneNumber;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\GroupEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\GroupEventFactory;

/**
 * The value of a `group_lifecycle_update`, `group_participants_update`,
 * `group_settings_update` or `group_status_update` change.
 */
final readonly class GroupsValue implements PhoneNumberChange
{
    use BelongsToPhoneNumber;

    public const FIELDS = ['group_lifecycle_update', 'group_participants_update', 'group_settings_update', 'group_status_update'];

    /**
     * @param  list<GroupEvent>  $events
     */
    public function __construct(
        public Metadata $metadata,
        public array $events,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        return new self(
            Metadata::from(Data::object($value, 'metadata')),
            array_values(array_filter(
                array_map(GroupEventFactory::make(...), Data::objects($value, 'groups')),
                static fn (?GroupEvent $event): bool => $event instanceof GroupEvent,
            )),
        );
    }

    public function updates(): array
    {
        return $this->events;
    }
}

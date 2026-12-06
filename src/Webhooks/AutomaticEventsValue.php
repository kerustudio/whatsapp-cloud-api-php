<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\Ads\AutomaticEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\BelongsToPhoneNumber;

/**
 * A change in the `automatic_events` field: leads and purchases detected in Click to WhatsApp
 * ad chats.
 */
final readonly class AutomaticEventsValue implements PhoneNumberChange
{
    use BelongsToPhoneNumber;

    public const FIELD = 'automatic_events';

    /**
     * @param  list<AutomaticEvent>  $events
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
        $events = [];

        foreach (Data::objects($value, 'automatic_events') as $event) {
            $id = Data::string($event, 'id');
            $purchase = Data::object($event, 'custom_data');

            if ($id !== null) {
                $events[] = new AutomaticEvent(
                    $id,
                    Data::string($event, 'event_name'),
                    Data::string($event, 'ctwa_clid'),
                    Data::string($purchase, 'currency'),
                    Data::int($purchase, 'value'),
                    Data::time($event, 'timestamp'),
                );
            }
        }

        return new self(Metadata::from(Data::object($value, 'metadata')), $events);
    }

    public function updates(): array
    {
        return $this->events;
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallEventFactory;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallStatusUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\BelongsToPhoneNumber;

/**
 * A change in the `calls` field: call events and the statuses of calls you placed.
 */
final readonly class CallsValue implements PhoneNumberChange
{
    use BelongsToPhoneNumber;

    public const FIELD = 'calls';

    /**
     * @param  list<ContactProfile>  $contacts
     * @param  list<CallEvent>  $events
     * @param  list<CallStatusUpdate>  $statuses
     * @param  list<ReportedError>  $errors
     */
    public function __construct(
        public Metadata $metadata,
        public array $contacts,
        public array $events,
        public array $statuses,
        public array $errors,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        $contacts = array_map(ContactProfile::from(...), Data::objects($value, 'contacts'));
        $errors = ReportedError::listFrom($value);
        $factory = new CallEventFactory($contacts, $errors);

        return new self(
            Metadata::from(Data::object($value, 'metadata')),
            $contacts,
            array_values(array_filter(array_map($factory->event(...), Data::objects($value, 'calls')))),
            array_values(array_filter(array_map($factory->status(...), Data::objects($value, 'statuses')))),
            $errors,
        );
    }

    public function updates(): array
    {
        return [...$this->events, ...$this->statuses];
    }
}

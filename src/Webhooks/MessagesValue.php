<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\BelongsToPhoneNumber;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\MessageFactory;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\PaymentUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\Status;

/**
 * The value of a `messages` change: incoming messages, statuses of sent messages, payment
 * updates, or errors.
 */
final readonly class MessagesValue implements PhoneNumberChange
{
    use BelongsToPhoneNumber;

    public const FIELD = 'messages';

    /**
     * @param  list<ContactProfile>  $contacts
     * @param  list<IncomingMessage>  $messages
     * @param  list<Status>  $statuses
     * @param  list<PaymentUpdate>  $payments
     * @param  list<ReportedError>  $errors
     */
    public function __construct(
        public Metadata $metadata,
        public array $contacts,
        public array $messages,
        public array $statuses,
        public array $payments,
        public array $errors,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        $contacts = array_map(ContactProfile::from(...), Data::objects($value, 'contacts'));
        $factory = new MessageFactory($contacts);
        $statuses = Data::objects($value, 'statuses');
        $isPayment = static fn (array $status): bool => Data::string($status, 'type') === PaymentUpdate::TYPE;

        return new self(
            Metadata::from(Data::object($value, 'metadata')),
            $contacts,
            array_values(array_filter(
                array_map($factory->make(...), Data::objects($value, 'messages')),
                static fn (?IncomingMessage $message): bool => $message instanceof IncomingMessage,
            )),
            array_values(array_filter(
                array_map(static fn (array $status): ?Status => Status::from($status, $contacts), array_filter($statuses, static fn (array $status): bool => ! $isPayment($status))),
                static fn (?Status $status): bool => $status instanceof Status,
            )),
            array_values(array_filter(
                array_map(PaymentUpdate::from(...), array_filter($statuses, $isPayment)),
                static fn (?PaymentUpdate $payment): bool => $payment instanceof PaymentUpdate,
            )),
            ReportedError::listFrom($value),
        );
    }

    public function updates(): array
    {
        return [...$this->messages, ...$this->statuses, ...$this->payments];
    }
}

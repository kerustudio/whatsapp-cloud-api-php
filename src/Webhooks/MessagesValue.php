<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\BelongsToPhoneNumber;
use KeruStudio\WhatsAppCloudApi\Webhooks\Marketing\LandingPageView;
use KeruStudio\WhatsAppCloudApi\Webhooks\Marketing\LinkClick;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\MessageFactory;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\PaymentUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\Status;

/**
 * The value of a `messages` change: incoming messages, statuses of sent messages, payment
 * updates, marketing message clicks and landing page views, or errors. Meta adds user action
 * types over time, and those this package doesn't know are skipped.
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
     * @param  list<LinkClick>  $linkClicks
     * @param  list<LandingPageView>  $landingPageViews
     */
    public function __construct(
        public Metadata $metadata,
        public array $contacts,
        public array $messages,
        public array $statuses,
        public array $payments,
        public array $errors,
        public array $linkClicks = [],
        public array $landingPageViews = [],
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
        $actions = static fn (string $type): array => array_values(array_filter(
            Data::objects($value, 'user_actions'),
            static fn (array $action): bool => Data::string($action, 'action_type') === $type,
        ));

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
            array_map(LinkClick::from(...), $actions(LinkClick::ACTION)),
            array_map(LandingPageView::from(...), $actions(LandingPageView::ACTION)),
        );
    }

    public function updates(): array
    {
        return [...$this->messages, ...$this->statuses, ...$this->payments, ...$this->linkClicks, ...$this->landingPageViews];
    }
}

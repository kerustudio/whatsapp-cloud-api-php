<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\Account\AccountAlert;
use KeruStudio\WhatsAppCloudApi\Webhooks\Account\AccountReviewUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Account\AccountUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Account\BusinessCapabilityUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Account\SecurityUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Ads\AutomaticEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp\ContactSync;
use KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp\HistoryChunk;
use KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp\HistoryMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp\MessageEcho;
use KeruStudio\WhatsAppCloudApi\Webhooks\Calls\CallEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Flows\FlowEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\GroupEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Marketing\LandingPageView;
use KeruStudio\WhatsAppCloudApi\Webhooks\Marketing\LinkClick;
use KeruStudio\WhatsAppCloudApi\Webhooks\Marketing\UserPreferenceUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Partners\PartnerSolutionUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\PhoneNumbers\PhoneNumberNameUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\PhoneNumbers\PhoneNumberQualityUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\PaymentUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\Status;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateCategoryUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateComponentsUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateQualityUpdate;
use KeruStudio\WhatsAppCloudApi\Webhooks\Templates\TemplateStatusUpdate;

/**
 * One webhook request. Meta may batch up to 1000 updates into it, across accounts and
 * fields, so the helpers below gather them from every entry and change.
 */
final readonly class Notification
{
    /**
     * @param  list<Entry>  $entries
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public ?string $object,
        public array $entries,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(Data::string($data, 'object'), array_map(Entry::from(...), Data::objects($data, 'entry')), $data);
    }

    /**
     * @return list<Change>
     */
    public function changes(?string $field = null): array
    {
        $changes = [];

        foreach ($this->entries as $entry) {
            foreach ($entry->changes as $change) {
                if ($field === null || $change->field === $field) {
                    $changes[] = $change;
                }
            }
        }

        return $changes;
    }

    /**
     * Every message users sent, in order.
     *
     * @return list<IncomingMessage>
     */
    public function messages(): array
    {
        return $this->collect(MessagesValue::class, static fn (MessagesValue $value): array => $value->messages);
    }

    /**
     * @return list<Status>
     */
    public function statuses(): array
    {
        return $this->collect(MessagesValue::class, static fn (MessagesValue $value): array => $value->statuses);
    }

    /**
     * Payment updates for orders paid through a gateway in India.
     *
     * @return list<PaymentUpdate>
     */
    public function payments(): array
    {
        return $this->collect(MessagesValue::class, static fn (MessagesValue $value): array => $value->payments);
    }

    /**
     * Taps on marketing messages sent through the Marketing Messages API.
     *
     * @return list<LinkClick>
     */
    public function linkClicks(): array
    {
        return $this->collect(MessagesValue::class, static fn (MessagesValue $value): array => $value->linkClicks);
    }

    /**
     * @return list<LandingPageView>
     */
    public function landingPageViews(): array
    {
        return $this->collect(MessagesValue::class, static fn (MessagesValue $value): array => $value->landingPageViews);
    }

    /**
     * App and account errors from `messages` changes. Errors for single messages are on the
     * message or status they belong to.
     *
     * @return list<ReportedError>
     */
    public function errors(): array
    {
        return $this->collect(MessagesValue::class, static fn (MessagesValue $value): array => $value->errors);
    }

    /**
     * Call events and the statuses of calls you placed, in order.
     *
     * @return list<CallEvent>
     */
    public function calls(): array
    {
        return $this->collect(CallsValue::class, static fn (CallsValue $value): array => [...$value->events, ...$value->statuses]);
    }

    /**
     * Group events from every group field, in order.
     *
     * @return list<GroupEvent>
     */
    public function groupEvents(): array
    {
        return $this->collect(GroupsValue::class, static fn (GroupsValue $value): array => $value->events);
    }

    /**
     * Messages the business sent from the WhatsApp Business app.
     *
     * @return list<MessageEcho>
     */
    public function echoes(): array
    {
        return $this->collect(MessageEchoesValue::class, static fn (MessageEchoesValue $value): array => $value->echoes);
    }

    /**
     * Chunks of WhatsApp Business app chat history.
     *
     * @return list<HistoryChunk>
     */
    public function historyChunks(): array
    {
        return $this->collect(HistoryValue::class, static fn (HistoryValue $value): array => $value->chunks);
    }

    /**
     * The media of history messages that arrived as placeholders.
     *
     * @return list<HistoryMessage>
     */
    public function historyMedia(): array
    {
        return $this->collect(HistoryValue::class, static fn (HistoryValue $value): array => $value->media);
    }

    /**
     * Contacts synchronized from the WhatsApp Business app.
     *
     * @return list<ContactSync>
     */
    public function contactSyncs(): array
    {
        return $this->collect(AppStateSyncValue::class, static fn (AppStateSyncValue $value): array => $value->contacts);
    }

    /**
     * @return list<UserPreferenceUpdate>
     */
    public function userPreferences(): array
    {
        return $this->collect(UserPreferencesValue::class, static fn (UserPreferencesValue $value): array => $value->preferences);
    }

    /**
     * @return list<AutomaticEvent>
     */
    public function automaticEvents(): array
    {
        return $this->collect(AutomaticEventsValue::class, static fn (AutomaticEventsValue $value): array => $value->events);
    }

    /**
     * Everything that happened, in the order Meta sent it: messages, their statuses and
     * payment updates, call and group events, WhatsApp Business app updates and account
     * events. Changes this package doesn't parse are left out, and {@see changes()} holds
     * them.
     *
     * @return list<Update>
     */
    public function updates(): array
    {
        $updates = [];

        foreach ($this->changes() as $change) {
            array_push($updates, ...$change->updates());
        }

        return $updates;
    }

    /**
     * The parsed values of one kind across every change, such as
     * `$notification->values(FlowEvent::class)`.
     *
     * @template T of ChangeValue
     *
     * @param  class-string<T>  $class
     * @return list<T>
     */
    public function values(string $class): array
    {
        $values = [];

        foreach ($this->changes() as $change) {
            $value = $change->parsedAs($class);

            if ($value !== null) {
                $values[] = $value;
            }
        }

        return $values;
    }

    /**
     * @return list<UsernameUpdate>
     */
    public function usernameUpdates(): array
    {
        return $this->values(UsernameUpdate::class);
    }

    /**
     * @return list<TemplateStatusUpdate>
     */
    public function templateStatusUpdates(): array
    {
        return $this->values(TemplateStatusUpdate::class);
    }

    /**
     * @return list<TemplateQualityUpdate>
     */
    public function templateQualityUpdates(): array
    {
        return $this->values(TemplateQualityUpdate::class);
    }

    /**
     * @return list<TemplateCategoryUpdate>
     */
    public function templateCategoryUpdates(): array
    {
        return $this->values(TemplateCategoryUpdate::class);
    }

    /**
     * @return list<TemplateComponentsUpdate>
     */
    public function templateComponentsUpdates(): array
    {
        return $this->values(TemplateComponentsUpdate::class);
    }

    /**
     * @return list<PhoneNumberQualityUpdate>
     */
    public function phoneNumberQualityUpdates(): array
    {
        return $this->values(PhoneNumberQualityUpdate::class);
    }

    /**
     * @return list<PhoneNumberNameUpdate>
     */
    public function phoneNumberNameUpdates(): array
    {
        return $this->values(PhoneNumberNameUpdate::class);
    }

    /**
     * @return list<FlowEvent>
     */
    public function flowEvents(): array
    {
        return $this->values(FlowEvent::class);
    }

    /**
     * @return list<AccountUpdate>
     */
    public function accountUpdates(): array
    {
        return $this->values(AccountUpdate::class);
    }

    /**
     * @return list<AccountAlert>
     */
    public function accountAlerts(): array
    {
        return $this->values(AccountAlert::class);
    }

    /**
     * @return list<AccountReviewUpdate>
     */
    public function accountReviewUpdates(): array
    {
        return $this->values(AccountReviewUpdate::class);
    }

    /**
     * @return list<BusinessCapabilityUpdate>
     */
    public function businessCapabilityUpdates(): array
    {
        return $this->values(BusinessCapabilityUpdate::class);
    }

    /**
     * @return list<SecurityUpdate>
     */
    public function securityUpdates(): array
    {
        return $this->values(SecurityUpdate::class);
    }

    /**
     * @return list<PartnerSolutionUpdate>
     */
    public function partnerSolutionUpdates(): array
    {
        return $this->values(PartnerSolutionUpdate::class);
    }

    /**
     * The items one kind of value carries, across every change.
     *
     * @template V of ChangeValue
     * @template T
     *
     * @param  class-string<V>  $class
     * @param  callable(V): list<T>  $pick
     * @return list<T>
     */
    private function collect(string $class, callable $pick): array
    {
        $items = [];

        foreach ($this->values($class) as $value) {
            array_push($items, ...$pick($value));
        }

        return $items;
    }
}

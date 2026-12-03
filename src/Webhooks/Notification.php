<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\Groups\GroupEvent;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Statuses\Status;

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
        return $this->collect(static fn (MessagesValue $value): array => $value->messages);
    }

    /**
     * @return list<Status>
     */
    public function statuses(): array
    {
        return $this->collect(static fn (MessagesValue $value): array => $value->statuses);
    }

    /**
     * App and account errors from `messages` changes. Errors for single messages are on the
     * message or status they belong to.
     *
     * @return list<ReportedError>
     */
    public function errors(): array
    {
        return $this->collect(static fn (MessagesValue $value): array => $value->errors);
    }

    /**
     * Group events from every group field, in order.
     *
     * @return list<GroupEvent>
     */
    public function groupEvents(): array
    {
        $events = [];

        foreach ($this->changes() as $change) {
            $groups = $change->groups();

            if ($groups instanceof GroupsValue) {
                array_push($events, ...$groups->events);
            }
        }

        return $events;
    }

    /**
     * @return list<UsernameUpdate>
     */
    public function usernameUpdates(): array
    {
        $updates = [];

        foreach ($this->changes(UsernameUpdate::FIELD) as $change) {
            if ($change->usernameUpdate() instanceof UsernameUpdate) {
                $updates[] = $change->usernameUpdate();
            }
        }

        return $updates;
    }

    /**
     * @template T
     *
     * @param  callable(MessagesValue): list<T>  $pick
     * @return list<T>
     */
    private function collect(callable $pick): array
    {
        $items = [];

        foreach ($this->changes('messages') as $change) {
            $value = $change->messages();

            if ($value instanceof MessagesValue) {
                array_push($items, ...$pick($value));
            }
        }

        return $items;
    }
}

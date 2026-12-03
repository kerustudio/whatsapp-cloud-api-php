<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

/**
 * One change in a webhook, named by the field you subscribed to. `messages` changes are
 * parsed into {@see MessagesValue}; other fields keep their value as Meta sent it.
 */
final readonly class Change
{
    /**
     * @param  array<string, mixed>  $value
     */
    public function __construct(
        public string $field,
        public array $value,
        public ?MessagesValue $messages,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(string $field, array $value): self
    {
        return new self($field, $value, $field === 'messages' ? MessagesValue::from($value) : null);
    }
}

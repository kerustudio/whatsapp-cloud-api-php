<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

/**
 * One change in a webhook, named by the field you subscribed to. Messages, groups and
 * business username changes are parsed; other fields keep their value as Meta sent it.
 */
final readonly class Change
{
    /**
     * @param  array<string, mixed>  $value
     */
    public function __construct(
        public string $field,
        public array $value,
        public MessagesValue|GroupsValue|UsernameUpdate|null $parsed,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(string $field, array $value): self
    {
        return new self($field, $value, match (true) {
            $field === 'messages' => MessagesValue::from($value),
            in_array($field, GroupsValue::FIELDS, true) => GroupsValue::from($value),
            $field === UsernameUpdate::FIELD => UsernameUpdate::from($value),
            default => null,
        });
    }

    public function messages(): ?MessagesValue
    {
        return $this->parsed instanceof MessagesValue ? $this->parsed : null;
    }

    public function groups(): ?GroupsValue
    {
        return $this->parsed instanceof GroupsValue ? $this->parsed : null;
    }

    public function usernameUpdate(): ?UsernameUpdate
    {
        return $this->parsed instanceof UsernameUpdate ? $this->parsed : null;
    }
}

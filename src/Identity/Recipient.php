<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Identity;

/**
 * Who a message goes to: a phone number, a BSUID, a user, or a group.
 *
 * For a user with both a phone number and a BSUID, both are sent. WhatsApp then uses the
 * phone number, which Meta recommends because it keeps phone numbers coming in webhooks.
 */
final readonly class Recipient
{
    private function __construct(
        public RecipientType $type,
        public ?string $to,
        public ?Bsuid $bsuid,
    ) {}

    /**
     * A string is read as a BSUID when it looks like one, otherwise as a phone number.
     */
    public static function from(self|User|Group|Bsuid|string $recipient): self
    {
        return match (true) {
            $recipient instanceof self => $recipient,
            $recipient instanceof Group => new self(RecipientType::Group, $recipient->id, null),
            $recipient instanceof Bsuid => new self(RecipientType::Individual, null, $recipient),
            $recipient instanceof User => new self(RecipientType::Individual, $recipient->phone, $recipient->userId ?? $recipient->parentUserId),
            Bsuid::isValid($recipient) => new self(RecipientType::Individual, null, Bsuid::from($recipient)),
            default => new self(RecipientType::Individual, PhoneNumber::normalise($recipient), null),
        };
    }

    public function isGroup(): bool
    {
        return $this->type === RecipientType::Group;
    }

    /**
     * @return array{recipient_type: string, to?: string, recipient?: string}
     */
    public function toArray(): array
    {
        $fields = ['recipient_type' => $this->type->value];

        if ($this->to !== null) {
            $fields['to'] = $this->to;
        }

        if ($this->bsuid instanceof Bsuid) {
            $fields['recipient'] = $this->bsuid->value;
        }

        return $fields;
    }
}

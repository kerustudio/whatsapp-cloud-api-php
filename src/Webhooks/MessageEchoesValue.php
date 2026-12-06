<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp\MessageEcho;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\BelongsToPhoneNumber;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\MessageFactory;

/**
 * A change in the `smb_message_echoes` field: messages the business sent from the WhatsApp
 * Business app.
 */
final readonly class MessageEchoesValue implements PhoneNumberChange
{
    use BelongsToPhoneNumber;

    public const FIELD = 'smb_message_echoes';

    /**
     * @param  list<MessageEcho>  $echoes
     */
    public function __construct(
        public Metadata $metadata,
        public array $echoes,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        $factory = new MessageFactory(array_map(ContactProfile::from(...), Data::objects($value, 'contacts')));

        return new self(
            Metadata::from(Data::object($value, 'metadata')),
            array_values(array_filter(array_map($factory->echo(...), Data::objects($value, 'message_echoes')))),
        );
    }

    public function updates(): array
    {
        return $this->echoes;
    }
}

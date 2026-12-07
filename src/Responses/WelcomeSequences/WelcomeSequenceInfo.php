<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\WelcomeSequences;

use JsonException;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\WelcomeSequences\WelcomeSequence;

/**
 * A stored welcome message sequence, and whether an ad uses it. A sequence linked to an active
 * ad can be neither changed nor deleted (error 4027012).
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/ctwa/welcome-message-sequences
 */
final readonly class WelcomeSequenceInfo
{
    public function __construct(
        public string $id,
        public ?string $name,
        public ?WelcomeSequence $sequence,
        public bool $usedInAd,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): ?self
    {
        $id = Data::id($data, 'sequence_id');

        if ($id === null) {
            return null;
        }

        $sequence = self::sequence($data['welcome_message_sequence'] ?? null);

        return new self($id, Data::string($data, 'name'), $sequence === null ? null : WelcomeSequence::from($sequence), Data::bool($data, 'is_used_in_ad'));
    }

    /**
     * Meta's samples show the sequence as a JSON object, which it may send encoded as a string.
     *
     * @return array<string, mixed>|null
     */
    private static function sequence(mixed $value): ?array
    {
        if (is_string($value)) {
            try {
                $value = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return null;
            }
        }

        if (! is_array($value) || array_is_list($value)) {
            return null;
        }

        /** @var array<string, mixed> $value */
        return $value;
    }
}

<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Messages;

use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;

/**
 * Meta accepted the message. Delivery is reported later through status webhooks.
 */
final readonly class SendResponse
{
    public const HELD_FOR_QUALITY_ASSESSMENT = 'held_for_quality_assessment';

    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $messageId,
        public ?string $input,
        public ?string $waId,
        public ?Bsuid $userId,
        public ?Bsuid $parentUserId,
        public ?string $pacingStatus,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws UnexpectedResponse when Meta's answer has no message ID
     */
    public static function from(array $data): self
    {
        $contact = self::first($data['contacts'] ?? null);
        $message = self::first($data['messages'] ?? null);
        $messageId = self::string($message, 'id') ?? throw UnexpectedResponse::missing('message ID', $data);

        return new self(
            $messageId,
            self::string($contact, 'input'),
            self::string($contact, 'wa_id'),
            self::bsuid($contact, 'user_id'),
            self::bsuid($contact, 'parent_user_id'),
            self::string($message, 'message_status'),
            $data,
        );
    }

    /**
     * Whether Meta is holding the template message back for a quality check (template pacing).
     */
    public function isPaced(): bool
    {
        return $this->pacingStatus === self::HELD_FOR_QUALITY_ASSESSMENT;
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function first(mixed $list): array
    {
        return is_array($list) && isset($list[0]) && is_array($list[0]) ? $list[0] : [];
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private static function string(array $data, string $key): ?string
    {
        return isset($data[$key]) && is_string($data[$key]) ? $data[$key] : null;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private static function bsuid(array $data, string $key): ?Bsuid
    {
        $value = self::string($data, $key);

        return $value !== null && Bsuid::isValid($value) ? Bsuid::from($value) : null;
    }
}

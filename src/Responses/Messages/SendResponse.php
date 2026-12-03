<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Responses\Messages;

use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Support\Data;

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
        $contact = Data::objects($data, 'contacts')[0] ?? [];
        $message = Data::objects($data, 'messages')[0] ?? [];
        $messageId = Data::string($message, 'id') ?? throw UnexpectedResponse::missing('message ID', $data);

        return new self(
            $messageId,
            Data::string($contact, 'input'),
            Data::string($contact, 'wa_id'),
            Bsuid::tryFrom(Data::string($contact, 'user_id')),
            Bsuid::tryFrom(Data::string($contact, 'parent_user_id')),
            Data::string($message, 'message_status'),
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
}

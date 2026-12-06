<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Statuses;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Fingerprint;
use KeruStudio\WhatsAppCloudApi\Support\Identities;
use KeruStudio\WhatsAppCloudApi\Webhooks\ContactProfile;
use KeruStudio\WhatsAppCloudApi\Webhooks\Update;

/**
 * What happened to a message you sent: sent, delivered, read, played or failed. {@see
 * $messageId} is the ID the send returned.
 */
final readonly class Status implements Update
{
    /**
     * @param  list<ReportedError>  $errors
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $messageId,
        public string $value,
        public ?DateTimeImmutable $at,
        public ?User $recipient,
        public ?Group $group,
        public ?string $groupParticipant,
        public ?string $recipientIdentityKeyHash,
        public ?string $callbackData,
        public ?Conversation $conversation,
        public ?Pricing $pricing,
        public array $errors,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<ContactProfile>  $contacts
     */
    public static function from(array $data, array $contacts = []): ?self
    {
        $messageId = Data::string($data, 'id');
        $value = Data::string($data, 'status');

        if ($messageId === null || $value === null) {
            return null;
        }

        $toGroup = Data::string($data, 'recipient_type') === 'group';
        $recipientId = Data::string($data, 'recipient_id');
        $conversation = Data::object($data, 'conversation');
        $pricing = Data::object($data, 'pricing');

        return new self(
            $messageId,
            $value,
            Data::time($data, 'timestamp'),
            $toGroup ? null : self::recipient($data, $contacts),
            $toGroup && $recipientId !== null && trim($recipientId) !== '' ? Group::id($recipientId) : null,
            $toGroup ? Identities::phone(Data::string($data, 'recipient_participant_id')) : null,
            Data::string($data, 'recipient_identity_key_hash'),
            Data::string($data, 'biz_opaque_callback_data'),
            $conversation === [] ? null : Conversation::from($conversation),
            $pricing === [] ? null : Pricing::from($pricing),
            ReportedError::listFrom($data),
            $data,
        );
    }

    /**
     * The status, or null for one Meta added after this package was released.
     */
    public function status(): ?MessageStatus
    {
        return MessageStatus::tryFrom($this->value);
    }

    public function is(MessageStatus $status): bool
    {
        return $this->value === $status->value;
    }

    public function isFailed(): bool
    {
        return $this->is(MessageStatus::Failed);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<ContactProfile>  $contacts
     */
    private static function recipient(array $data, array $contacts): ?User
    {
        $phone = Identities::phone(Data::string($data, 'recipient_id'));
        $userId = Data::string($data, 'recipient_user_id');
        $profile = null;

        foreach ($contacts as $contact) {
            if ($contact->matches($phone, Bsuid::tryFrom($userId))) {
                $profile = $contact->user;

                break;
            }
        }

        return Identities::user(
            $phone,
            $userId,
            Data::string($data, 'recipient_parent_user_id'),
            $profile?->username,
            $profile?->name,
        );
    }

    public function dedupeKey(): string
    {
        return "status:{$this->messageId}:{$this->value}:".Fingerprint::of($this->raw);
    }
}

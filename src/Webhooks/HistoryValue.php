<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks;

use DateTimeImmutable;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Identities;
use KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp\HistoryChunk;
use KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp\HistoryMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp\HistoryThread;
use KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp\MessageEcho;
use KeruStudio\WhatsAppCloudApi\Webhooks\Concerns\BelongsToPhoneNumber;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\IncomingMessage;
use KeruStudio\WhatsAppCloudApi\Webhooks\Messages\MessageFactory;

/**
 * A change in the `history` field: chunks of a WhatsApp Business app chat history, or the media
 * of earlier placeholders, sent by the user in `messages` or by the business in
 * `message_echoes`.
 */
final readonly class HistoryValue implements PhoneNumberChange
{
    use BelongsToPhoneNumber;

    public const FIELD = 'history';

    /**
     * @param  list<HistoryChunk>  $chunks
     * @param  list<HistoryMessage>  $media
     */
    public function __construct(
        public Metadata $metadata,
        public array $chunks,
        public array $media,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function from(array $value, ?DateTimeImmutable $at = null): self
    {
        $metadata = Metadata::from(Data::object($value, 'metadata'));
        $factory = new MessageFactory(array_map(ContactProfile::from(...), Data::objects($value, 'contacts')));

        $fromUsers = array_filter(array_map($factory->make(...), Data::objects($value, 'messages')));
        $fromBusiness = array_filter(array_map($factory->echo(...), Data::objects($value, 'message_echoes')));

        return new self(
            $metadata,
            array_map(static fn (array $chunk): HistoryChunk => self::chunk($chunk, $factory, $metadata), Data::objects($value, 'history')),
            [
                ...array_map(static fn (IncomingMessage $message): HistoryMessage => new HistoryMessage($message, $message->from, false, null), array_values($fromUsers)),
                ...array_map(static fn (MessageEcho $echo): HistoryMessage => new HistoryMessage($echo->message, $echo->to, true, null), array_values($fromBusiness)),
            ],
        );
    }

    public function updates(): array
    {
        return [...$this->chunks, ...$this->media];
    }

    /**
     * @param  array<string, mixed>  $chunk
     */
    private static function chunk(array $chunk, MessageFactory $factory, Metadata $metadata): HistoryChunk
    {
        $progress = Data::object($chunk, 'metadata');

        return new HistoryChunk(
            Data::int($progress, 'phase'),
            Data::int($progress, 'chunk_order'),
            Data::int($progress, 'progress'),
            array_map(static fn (array $thread): HistoryThread => self::thread($thread, $factory, $metadata), Data::objects($chunk, 'threads')),
            ReportedError::listFrom($chunk),
        );
    }

    /**
     * @param  array<string, mixed>  $thread
     */
    private static function thread(array $thread, MessageFactory $factory, Metadata $metadata): HistoryThread
    {
        $context = Data::object($thread, 'context');
        $user = Identities::fromObject($context) ?? Identities::user(Data::string($thread, 'id'), null, null);
        $messages = [];

        foreach (Data::objects($thread, 'messages') as $message) {
            $fromBusiness = self::isFromBusiness($message, $metadata);
            $parsed = $fromBusiness ? $factory->outgoing($message) : $factory->make($message);

            if ($parsed instanceof IncomingMessage) {
                $messages[] = new HistoryMessage($parsed, $user ?? $parsed->from, $fromBusiness, Data::string(Data::object($message, 'history_context'), 'status'));
            }
        }

        return new HistoryThread($user, $messages);
    }

    /**
     * Messages from the user name their BSUID, while the business's come from its own number.
     *
     * @param  array<string, mixed>  $message
     */
    private static function isFromBusiness(array $message, Metadata $metadata): bool
    {
        if (Data::string($message, 'from_user_id') !== null) {
            return false;
        }

        $from = Identities::phone(Data::string($message, 'from'));

        return $from !== null && $from === Identities::phone($metadata->displayPhoneNumber);
    }
}

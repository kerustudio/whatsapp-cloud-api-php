<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Webhooks\Messages;

use JsonException;
use KeruStudio\WhatsAppCloudApi\Commerce\DeliveryAddress;
use KeruStudio\WhatsAppCloudApi\Identity\Bsuid;
use KeruStudio\WhatsAppCloudApi\Identity\Group;
use KeruStudio\WhatsAppCloudApi\Identity\User;
use KeruStudio\WhatsAppCloudApi\Responses\ReportedError;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Identities;
use KeruStudio\WhatsAppCloudApi\Webhooks\BusinessApp\MessageEcho;
use KeruStudio\WhatsAppCloudApi\Webhooks\ContactProfile;

/**
 * Turns one object of a webhook's `messages` array into a typed message. Required fields
 * that are missing make it an {@see UnknownMessage} rather than one with made-up values.
 *
 * @internal
 */
final readonly class MessageFactory
{
    /**
     * @param  list<ContactProfile>  $contacts  the webhook's `contacts`, for names and usernames
     */
    public function __construct(private array $contacts = []) {}

    /**
     * @param  array<string, mixed>  $message
     */
    public function make(array $message): ?IncomingMessage
    {
        $id = Data::string($message, 'id');

        return $id === null ? null : $this->build($message, $this->envelope($id, $message, $this->user($message, 'from')));
    }

    /**
     * A message the business sent, which has no WhatsApp user as its sender.
     *
     * @param  array<string, mixed>  $message
     */
    public function outgoing(array $message): ?IncomingMessage
    {
        $id = Data::string($message, 'id');

        return $id === null ? null : $this->build($message, $this->envelope($id, $message, null));
    }

    /**
     * A message the business sent from the WhatsApp Business app, with its recipient.
     *
     * @param  array<string, mixed>  $echo
     */
    public function echo(array $echo): ?MessageEcho
    {
        $message = $this->outgoing($echo);

        return $message instanceof IncomingMessage ? new MessageEcho($message, $this->user($echo, 'to')) : null;
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function build(array $message, Envelope $envelope): IncomingMessage
    {
        $type = Data::string($message, 'type');
        $content = $type === null ? [] : Data::object($message, $type);

        return match ($type) {
            'text' => $this->text($envelope, $content),
            'image' => new ImageMessage($envelope, ReceivedMedia::from($content)),
            'video' => new VideoMessage($envelope, ReceivedMedia::from($content)),
            'audio' => new AudioMessage($envelope, ReceivedMedia::from($content), Data::bool($content, 'voice')),
            'document' => new DocumentMessage($envelope, ReceivedMedia::from($content), Data::string($content, 'filename')),
            'sticker' => new StickerMessage($envelope, ReceivedMedia::from($content), Data::bool($content, 'animated')),
            'location' => new LocationMessage(
                $envelope,
                Data::float($content, 'latitude'),
                Data::float($content, 'longitude'),
                Data::string($content, 'name'),
                Data::string($content, 'address'),
                Data::string($content, 'url'),
            ),
            'reaction' => new ReactionMessage($envelope, Data::string($content, 'message_id'), Data::string($content, 'emoji')),
            'button' => new ButtonMessage($envelope, Data::string($content, 'text'), Data::string($content, 'payload')),
            'interactive' => $this->interactive($envelope, $content),
            'contacts' => new ContactsMessage($envelope, array_map(ReceivedContact::from(...), Data::objects($message, 'contacts'))),
            'order' => $this->order($envelope, $content),
            'edit' => $this->edit($envelope, $content),
            'revoke' => new RevokeMessage($envelope, Data::string($content, 'original_message_id')),
            'system' => $this->system($envelope, $content),
            'unsupported' => new UnsupportedMessage($envelope, Data::string($content, 'type'), ReportedError::listFrom($message)),
            default => new UnknownMessage($envelope),
        };
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private function text(Envelope $envelope, array $content): IncomingMessage
    {
        $body = Data::string($content, 'body');

        return $body === null ? new UnknownMessage($envelope) : new TextMessage($envelope, $body);
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private function interactive(Envelope $envelope, array $content): IncomingMessage
    {
        $type = Data::string($content, 'type');
        $reply = $type === null ? [] : Data::object($content, $type);
        $id = Data::string($reply, 'id');

        return match (true) {
            $type === 'button_reply' && $id !== null => new ButtonReply($envelope, $id, Data::string($reply, 'title')),
            $type === 'list_reply' && $id !== null => new ListReply($envelope, $id, Data::string($reply, 'title'), Data::string($reply, 'description')),
            $type === 'nfm_reply' => $this->nativeFlowReply($envelope, $reply),
            $type === 'payment_method' => new PaymentMethodReply(
                $envelope,
                Data::string($reply, 'payment_method'),
                Data::string($reply, 'reference_id'),
                Data::string($reply, 'credential_id'),
                Data::string($reply, 'last_four_digits'),
                Data::time($reply, 'payment_timestamp'),
            ),
            $type === 'call_permission_reply' => new CallPermissionReply(
                $envelope,
                Data::string($reply, 'response'),
                Data::bool($reply, 'is_permanent'),
                Data::time($reply, 'expiration_timestamp'),
                Data::string($reply, 'response_source'),
            ),
            default => new UnknownMessage($envelope),
        };
    }

    /**
     * Address messages answer as native flows too, named `address_message`.
     *
     * @param  array<string, mixed>  $reply
     */
    private function nativeFlowReply(Envelope $envelope, array $reply): IncomingMessage
    {
        $name = Data::string($reply, 'name');
        $response = $this->json(Data::string($reply, 'response_json'));

        if ($name === 'address_message') {
            return new AddressReply(
                $envelope,
                DeliveryAddress::from(Data::object($response, 'values')),
                Data::string($response, 'saved_address_id'),
                Data::string($reply, 'body'),
            );
        }

        return new FlowReply($envelope, $name, $response);
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private function order(Envelope $envelope, array $content): OrderMessage
    {
        return new OrderMessage(
            $envelope,
            Data::string($content, 'catalog_id'),
            Data::string($content, 'text'),
            array_map(static fn (array $item): array => [
                'productRetailerId' => Data::string($item, 'product_retailer_id'),
                'quantity' => Data::int($item, 'quantity'),
                'itemPrice' => Data::float($item, 'item_price'),
                'currency' => Data::string($item, 'currency'),
            ], Data::objects($content, 'product_items')),
        );
    }

    /**
     * The edit's new content is parsed as a message of its own, carrying the original's ID.
     *
     * @param  array<string, mixed>  $content
     */
    private function edit(Envelope $envelope, array $content): IncomingMessage
    {
        $originalId = Data::string($content, 'original_message_id');
        $edited = Data::object($content, 'message');

        if ($originalId === null || $edited === []) {
            return new UnknownMessage($envelope);
        }

        $context = Data::object($edited, 'context');
        $editedEnvelope = new Envelope(
            $originalId,
            $envelope->sentAt,
            $envelope->from,
            $envelope->group,
            $context === [] ? null : Context::from($context),
            null,
            $edited,
        );

        return new EditMessage($envelope, $originalId, $this->build($edited, $editedEnvelope));
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private function system(Envelope $envelope, array $content): SystemMessage
    {
        return new SystemMessage(
            $envelope,
            Data::string($content, 'type'),
            Data::string($content, 'body'),
            Identities::phone(Data::string($content, 'wa_id')),
            Bsuid::tryFrom(Data::string($content, 'user_id')),
            Bsuid::tryFrom(Data::string($content, 'parent_user_id')),
            Bsuid::tryFrom(Data::string($content, 'previous_user_id')),
            Bsuid::tryFrom(Data::string($content, 'previous_parent_user_id')),
        );
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function envelope(string $id, array $message, ?User $from): Envelope
    {
        $context = Data::object($message, 'context');
        $referral = Data::object($message, 'referral');
        $groupId = Data::string($message, 'group_id');

        return new Envelope(
            $id,
            Data::time($message, 'timestamp'),
            $from,
            $groupId === null || trim($groupId) === '' ? null : Group::id($groupId),
            $context === [] ? null : Context::from($context),
            $referral === [] ? null : Referral::from($referral),
            $message,
        );
    }

    /**
     * The user on the `from` or `to` side of a message, with name and username from `contacts`.
     *
     * @param  array<string, mixed>  $message
     */
    private function user(array $message, string $side): ?User
    {
        $phone = Identities::phone(Data::string($message, $side));
        $userId = Data::string($message, "{$side}_user_id");
        $profile = ContactProfile::find($this->contacts, $phone, Bsuid::tryFrom($userId))?->user;

        return Identities::user(
            $phone ?? $profile?->phone,
            $userId ?? $profile?->userId?->value,
            Data::string($message, "{$side}_parent_user_id") ?? $profile?->parentUserId?->value,
            $profile?->username,
            $profile?->name,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function json(?string $json): array
    {
        if ($json === null) {
            return [];
        }

        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return Data::object(['data' => $data], 'data');
    }
}

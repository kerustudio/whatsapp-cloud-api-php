<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MessagesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnexpectedResponse;
use KeruStudio\WhatsAppCloudApi\Messages\Message;
use KeruStudio\WhatsAppCloudApi\Responses\Messages\SendResponse;
use KeruStudio\WhatsAppCloudApi\Support\Data;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

final readonly class Messages implements MessagesContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    public function send(Message $message): SendResponse
    {
        return SendResponse::from($this->transporter->request(Payload::post($this->path(), $message->toArray())));
    }

    /**
     * Sends a message encrypted as JWE, for a number with payload encryption enabled. The JWE's
     * plaintext is the body a message sends, and Meta answers with the response encrypted
     * the same way. Errors come back unencrypted.
     *
     * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/payload-encryption
     */
    public function sendEncrypted(string $encryptedContents): string
    {
        $data = $this->transporter->request(Payload::post($this->phoneNumberId.'/messages_encrypted', [
            'messaging_product' => 'whatsapp',
            'encrypted_contents' => Guard::filled($encryptedContents, 'encrypted contents'),
        ]));

        return Data::string($data, 'encrypted_contents') ?? throw UnexpectedResponse::missing('encrypted_contents', $data);
    }

    public function markAsRead(string $messageId, bool $showTyping = false): void
    {
        $body = ['messaging_product' => 'whatsapp', 'status' => 'read', 'message_id' => $messageId];

        if ($showTyping) {
            $body['typing_indicator'] = ['type' => 'text'];
        }

        $this->transporter->request(Payload::post($this->path(), $body));
    }

    private function path(): string
    {
        return $this->phoneNumberId.'/messages';
    }
}

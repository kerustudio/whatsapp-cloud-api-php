<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Resources;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MessagesContract;
use KeruStudio\WhatsAppCloudApi\Contracts\TransporterContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\UnsupportedInGroups;
use KeruStudio\WhatsAppCloudApi\Messages\Message;
use KeruStudio\WhatsAppCloudApi\Messages\SendableToGroup;
use KeruStudio\WhatsAppCloudApi\Responses\Messages\SendResponse;
use KeruStudio\WhatsAppCloudApi\Transporters\Payload;

final readonly class Messages implements MessagesContract
{
    public function __construct(
        private TransporterContract $transporter,
        private string $phoneNumberId,
    ) {}

    public function send(Message $message): SendResponse
    {
        if ($message->recipient()?->isGroup() === true && ! $message instanceof SendableToGroup) {
            throw UnsupportedInGroups::message($message);
        }

        return SendResponse::from($this->transporter->request(Payload::post($this->path(), $message->toArray())));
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

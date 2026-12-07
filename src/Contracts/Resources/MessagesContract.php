<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Contracts\Resources;

use KeruStudio\WhatsAppCloudApi\Messages\Message;
use KeruStudio\WhatsAppCloudApi\Responses\Messages\SendResponse;

interface MessagesContract
{
    public function send(Message $message): SendResponse;

    public function sendEncrypted(string $encryptedContents): string;

    /**
     * Marks a received message as read, and shows a typing indicator if asked to.
     * WhatsApp hides the indicator once you reply, or after 25 seconds.
     */
    public function markAsRead(string $messageId, bool $showTyping = false): void;
}

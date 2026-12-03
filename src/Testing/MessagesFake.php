<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MessagesContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Messages\Message;
use KeruStudio\WhatsAppCloudApi\Responses\Messages\SendResponse;
use Throwable;

/**
 * Records messages instead of sending them. Messages are still built, so one WhatsApp
 * would refuse fails here just as it would with the real client.
 */
final class MessagesFake implements MessagesContract
{
    /** @var list<Message> */
    private array $sent = [];

    /** @var list<array{messageId: string, showTyping: bool}> */
    private array $read = [];

    /** @var list<Throwable> */
    private array $failures = [];

    public function send(Message $message): SendResponse
    {
        $body = $message->toArray();

        if ($this->failures !== []) {
            throw array_shift($this->failures);
        }

        $this->sent[] = $message;
        $messageId = 'wamid.fake.'.count($this->sent);
        $recipient = $message->recipient()?->toArray() ?? [];

        return SendResponse::from([
            'messaging_product' => 'whatsapp',
            'contacts' => [array_filter([
                'input' => $recipient['to'] ?? $recipient['recipient'] ?? null,
                'wa_id' => $body['recipient_type'] === 'individual' ? $recipient['to'] ?? null : null,
                'user_id' => $recipient['recipient'] ?? null,
            ], static fn (?string $value): bool => $value !== null)],
            'messages' => [['id' => $messageId]],
        ]);
    }

    public function markAsRead(string $messageId, bool $showTyping = false): void
    {
        if ($this->failures !== []) {
            throw array_shift($this->failures);
        }

        $this->read[] = ['messageId' => $messageId, 'showTyping' => $showTyping];
    }

    /**
     * Makes the next request throw, such as a {@see GraphException}.
     */
    public function failWith(Throwable $failure): void
    {
        $this->failures[] = $failure;
    }

    /**
     * @return list<Message>
     */
    public function sent(): array
    {
        return $this->sent;
    }

    /**
     * @return list<array{messageId: string, showTyping: bool}>
     */
    public function read(): array
    {
        return $this->read;
    }
}

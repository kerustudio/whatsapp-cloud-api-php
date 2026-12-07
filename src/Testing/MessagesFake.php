<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Testing;

use KeruStudio\WhatsAppCloudApi\Contracts\Resources\MessagesContract;
use KeruStudio\WhatsAppCloudApi\Exceptions\GraphException;
use KeruStudio\WhatsAppCloudApi\Messages\Message;
use KeruStudio\WhatsAppCloudApi\Responses\Messages\SendResponse;
use KeruStudio\WhatsAppCloudApi\Support\Guard;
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

    /** @var list<string> */
    private array $encrypted = [];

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

    /**
     * Records the JWE and answers with a placeholder, since the fake holds no keys.
     */
    public function sendEncrypted(string $encryptedContents): string
    {
        Guard::filled($encryptedContents, 'encrypted contents');

        if ($this->failures !== []) {
            throw array_shift($this->failures);
        }

        $this->encrypted[] = $encryptedContents;

        return 'fake.encrypted.response.'.count($this->encrypted);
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
     * @return list<string>
     */
    public function sentEncrypted(): array
    {
        return $this->encrypted;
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

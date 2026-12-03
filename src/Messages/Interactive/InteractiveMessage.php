<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Message;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * A message the user acts on: buttons, a list, a link, a carousel, a flow and so on. Each
 * type offers only the parts Meta allows it, such as a header or a footer.
 */
abstract class InteractiveMessage extends Message
{
    protected ?Header $header = null;

    protected ?string $footer = null;

    private ?string $body = null;

    public function body(string $body): static
    {
        $message = clone $this;
        $message->body = Assert::text($body, $this->maxBodyLength(), 'body text');

        return $message;
    }

    final public function type(): string
    {
        return 'interactive';
    }

    public function describe(): string
    {
        return $this->interactiveType();
    }

    /**
     * The `interactive.type` Meta expects, such as `button` or `list`.
     */
    abstract protected function interactiveType(): string;

    /**
     * @return array<string, mixed>
     */
    abstract protected function action(): array;

    protected function maxBodyLength(): int
    {
        return 1024;
    }

    /**
     * Whether Meta refuses this type without body text.
     */
    protected function requiresBody(): bool
    {
        return true;
    }

    final protected function content(): array
    {
        if ($this->body === null && $this->requiresBody()) {
            throw InvalidMessage::missing('body', $this);
        }

        $content = ['type' => $this->interactiveType()];

        if ($this->header instanceof Header) {
            $content['header'] = $this->header->toArray();
        }

        if ($this->body !== null) {
            $content['body'] = ['text' => $this->body];
        }

        if ($this->footer !== null) {
            $content['footer'] = ['text' => $this->footer];
        }

        return [...$content, 'action' => $this->action()];
    }
}

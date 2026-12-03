<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages\Interactive;

use KeruStudio\WhatsAppCloudApi\Messages\Interactive\Concerns\HasFooter;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;

/**
 * Up to three buttons the user taps to reply. The tapped button's ID comes back in a
 * `button_reply` webhook.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/interactive-reply-buttons-messages
 */
final class ReplyButtons extends InteractiveMessage
{
    use HasFooter;

    public const MAX_BUTTONS = 3;

    /** @var list<array{id: string, title: string}> */
    private array $buttons = [];

    public function header(Header $header): self
    {
        $message = clone $this;
        $message->header = $header;

        return $message;
    }

    public function button(string $id, string $title): self
    {
        $buttons = [...$this->buttons, [
            'id' => Assert::text($id, 256, 'button ID'),
            'title' => Assert::text($title, 20, 'button title'),
        ]];

        Assert::count($buttons, 1, self::MAX_BUTTONS, 'reply buttons');
        Assert::unique(array_column($buttons, 'id'), 'button ID');
        Assert::unique(array_column($buttons, 'title'), 'button title');

        $message = clone $this;
        $message->buttons = $buttons;

        return $message;
    }

    protected function interactiveType(): string
    {
        return 'button';
    }

    protected function action(): array
    {
        Assert::count($this->buttons, 1, self::MAX_BUTTONS, 'reply buttons');

        return ['buttons' => array_map(
            static fn (array $button): array => ['type' => 'reply', 'reply' => $button],
            $this->buttons,
        )];
    }
}

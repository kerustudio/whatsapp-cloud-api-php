<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Messages;

use DateTimeInterface;
use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidMessage;
use KeruStudio\WhatsAppCloudApi\Messages\Support\Assert;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\Parameter;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\Parameters;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateButton;
use KeruStudio\WhatsAppCloudApi\Messages\Templates\TemplateCard;

/**
 * An approved message template, the only message you can send outside the 24-hour customer
 * service window. It holds values only for the template's variables.
 *
 * Groups accept text and media templates. Meta rejects other templates sent to a group.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/overview
 */
final class Template extends Message implements SendableToGroup
{
    public const MIN_CARDS = 2;

    public const MAX_CARDS = 10;

    private ?string $name = null;

    private ?string $language = null;

    private ?Parameter $header = null;

    /** @var list<array<string, mixed>> */
    private array $body = [];

    /** @var array<int, TemplateButton> */
    private array $buttons = [];

    private ?int $offerExpiresAt = null;

    /** @var list<TemplateCard> */
    private array $cards = [];

    /** @var array{url: string, title: string}|null */
    private ?array $tapTarget = null;

    /**
     * The template's name and the language code of the translation to send, such as `en_US`.
     */
    public function name(string $name, string $language): self
    {
        if (preg_match('/^[a-z0-9_]{1,512}$/', $name) !== 1) {
            throw InvalidMessage::invalid('template name', "[{$name}] can only hold lowercase letters, digits and underscores, up to 512 of them");
        }

        $message = clone $this;
        $message->name = $name;
        $message->language = Assert::filled($language, 'template language');

        return $message;
    }

    /**
     * The value for a header with a variable, or a media, location or product header.
     */
    public function header(Parameter $parameter): self
    {
        if ($parameter->type !== 'text' && ! $parameter->isHeaderOnly()) {
            throw InvalidMessage::invalid('template header', "can't take a {$parameter->type} parameter");
        }

        $message = clone $this;
        $message->header = $parameter;

        return $message;
    }

    /**
     * Values for the body's variables: a list for `{{1}}`, `{{2}}`…, or names as keys for
     * named parameters. Strings and numbers become text, and a {@see Parameter} gives any
     * other type.
     *
     * @param  array<array-key, Parameter|string|int|float>  $values
     */
    public function body(array $values): self
    {
        $message = clone $this;
        $message->body = Parameters::body($values);

        return $message;
    }

    public function button(TemplateButton $button): self
    {
        if (isset($this->buttons[$button->index])) {
            throw InvalidMessage::duplicate('template button index', (string) $button->index);
        }

        $message = clone $this;
        $message->buttons[$button->index] = $button;
        ksort($message->buttons);

        return $message;
    }

    /**
     * Fills an authentication template: its code appears in both the body and the button.
     */
    public function oneTimePassword(string $code): self
    {
        return $this->body([$code])->button(TemplateButton::oneTimePassword($code));
    }

    /**
     * When a limited-time offer template's offer ends.
     */
    public function offerExpiresAt(DateTimeInterface $expiresAt): self
    {
        $message = clone $this;
        $message->offerExpiresAt = (int) $expiresAt->format('Uv');

        return $message;
    }

    /**
     * Values for a carousel template's cards, in order.
     */
    public function cards(TemplateCard ...$cards): self
    {
        Assert::count($cards, self::MIN_CARDS, self::MAX_CARDS, 'carousel template cards');

        $message = clone $this;
        $message->cards = array_values($cards);

        return $message;
    }

    /**
     * Replaces the URL and title of the tap target in the delivered message.
     */
    public function tapTarget(string $url, string $title): self
    {
        $message = clone $this;
        $message->tapTarget = ['url' => Assert::url($url, 'tap target URL'), 'title' => Assert::filled($title, 'tap target title')];

        return $message;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function type(): string
    {
        return 'template';
    }

    protected function content(): array
    {
        if ($this->name === null || $this->language === null) {
            throw InvalidMessage::missing('name and language', $this);
        }

        $template = ['name' => $this->name, 'language' => ['code' => $this->language]];
        $components = $this->components();

        return $components === [] ? $template : [...$template, 'components' => $components];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function components(): array
    {
        $components = [];

        if ($this->header instanceof Parameter) {
            $components[] = ['type' => 'header', 'parameters' => [$this->header->toArray()]];
        }

        if ($this->body !== []) {
            $components[] = ['type' => 'body', 'parameters' => $this->body];
        }

        if ($this->offerExpiresAt !== null) {
            $components[] = ['type' => 'limited_time_offer', 'parameters' => [
                ['type' => 'limited_time_offer', 'limited_time_offer' => ['expiration_time_ms' => $this->offerExpiresAt]],
            ]];
        }

        foreach ($this->buttons as $button) {
            $components[] = $button->toArray();
        }

        if ($this->cards !== []) {
            $components[] = ['type' => 'carousel', 'cards' => array_map(
                static fn (TemplateCard $card, int $index): array => $card->toArray($index),
                $this->cards,
                array_keys($this->cards),
            )];
        }

        if ($this->tapTarget !== null) {
            $components[] = ['type' => 'tap_target_configuration', 'parameters' => [
                ['type' => 'tap_target_configuration', 'tap_target_configuration' => [$this->tapTarget]],
            ]];
        }

        return $components;
    }
}
